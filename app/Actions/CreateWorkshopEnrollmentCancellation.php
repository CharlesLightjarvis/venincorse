<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\CourseEnrollmentStatus;
use App\Enums\CoursePaymentMethod;
use App\Models\WorkshopEnrollment;
use App\Notifications\WorkshopEnrollmentCancelled;
use App\Services\TrialReservationLock;
use App\Services\WorkshopPaymentGateway;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * The teacher ends a workshop enrollment, refunding all, part or none of the payment through Stripe; the seat is freed
 * and the student emailed. The refund is recorded as soon as Stripe accepts it.
 */
final readonly class CreateWorkshopEnrollmentCancellation
{
    public function __construct(
        private WorkshopPaymentGateway $gateway,
        private TrialReservationLock $lock,
    ) {}

    public function handle(WorkshopEnrollment $enrollment, int $refundCents, string $reason): WorkshopEnrollment
    {
        return $this->lock->run($enrollment->id, function () use ($enrollment, $refundCents, $reason): WorkshopEnrollment {
            $enrollment->refresh()->load(['cohort', 'user']);
            if (! $enrollment->isCancellable()) {
                throw ValidationException::withMessages(['refund_cents' => __('workshops.cancellation_unavailable', [], 'fr')]);
            }
            if ($refundCents > $enrollment->paidCents() - $enrollment->refunded_cents) {
                throw ValidationException::withMessages(['refund_cents' => __('workshops.refund_too_high', [], 'fr')]);
            }

            if ($refundCents > 0 && ($enrollment->payment_method ?? CoursePaymentMethod::Stripe)->isManual()) {
                // The money never went through Stripe: the school refunds it itself and we only record the amount.
                $enrollment->increment('refunded_cents', $refundCents);
            } elseif ($refundCents > 0) {
                try {
                    $paymentIntent = $enrollment->stripe_session_id
                        ? ($this->gateway->session($enrollment->stripe_session_id)['payment_intent'] ?? null)
                        : null;
                    if (! is_string($paymentIntent)) {
                        throw ValidationException::withMessages(['refund_cents' => __('workshops.refund_failed', [], 'fr')]);
                    }
                    $this->gateway->refund($enrollment, $paymentIntent, $refundCents);
                } catch (ValidationException $exception) {
                    throw $exception;
                } catch (Throwable $exception) {
                    report($exception);

                    throw ValidationException::withMessages(['refund_cents' => __('workshops.refund_failed', [], 'fr')]);
                }
                $enrollment->increment('refunded_cents', $refundCents);
            }

            $enrollment->update([
                'status' => CourseEnrollmentStatus::Cancelled,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ]);
            $enrollment->user->notify(new WorkshopEnrollmentCancelled($enrollment->refresh(), $refundCents));

            return $enrollment;
        });
    }
}
