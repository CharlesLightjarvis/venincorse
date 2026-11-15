<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\CourseEnrollmentStatus;
use App\Enums\PermissionEnum;
use App\Models\ExamCohort;
use App\Models\ExamEnrollment;
use App\Models\User;
use App\Notifications\ExamEnrolled;
use App\Notifications\ExamEnrolledForTeacher;
use App\Notifications\ExamEnrollmentRefunded;
use App\Services\ExamPaymentGateway;
use App\Services\TrialPaymentGateway;
use App\Services\TrialReservationLock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Throwable;

/**
 * Applies a Stripe Checkout outcome to an exam enrollment (webhook, return from Stripe or scheduled catch-up).
 * A payment confirms the seat it held; a payment arriving after the hold expired only gets a seat if the group
 * still has one and has not started, otherwise it is refunded automatically.
 */
final readonly class ApplyExamEnrollmentPayment
{
    public function __construct(
        private ExamPaymentGateway $gateway,
        private CreateTrialPaymentAlert $alert,
        private TrialReservationLock $lock,
    ) {}

    /** @param array<string, mixed> $session */
    public function handle(array $session, string $eventType): void
    {
        $reference = data_get($session, 'metadata.exam_enrollment_id');
        if (! is_string($reference) || ($session['livemode'] ?? null) !== TrialPaymentGateway::liveMode()) {
            return;
        }

        $this->lock->run($reference, function () use ($session, $reference, $eventType): void {
            /** @var array{confirmed: ?ExamEnrollment, refundable: ?ExamEnrollment, alert: ?string} $outcome */
            $outcome = DB::transaction(fn (): array => $this->apply($session, $reference, $eventType), 5);

            if ($outcome['confirmed']) {
                $enrollment = $outcome['confirmed']->load(['cohort', 'user']);
                $enrollment->user->notify(new ExamEnrolled($enrollment));
                Notification::send(User::permission(PermissionEnum::ManageExams->value)->get(), new ExamEnrolledForTeacher($enrollment));
            }
            if ($outcome['refundable']) {
                $this->refundLatePayment($outcome['refundable'], $session['payment_intent'] ?? null);
            } elseif ($outcome['alert'] !== null) {
                $this->alert->handle(null, $outcome['alert'].' (inscription examen '.$reference.')');
            }
        });
    }

    /**
     * @param  array<string, mixed>  $session
     * @return array{confirmed: ?ExamEnrollment, refundable: ?ExamEnrollment, alert: ?string}
     */
    private function apply(array $session, string $reference, string $eventType): array
    {
        $none = ['confirmed' => null, 'refundable' => null, 'alert' => null];
        $enrollment = ExamEnrollment::query()->lockForUpdate()->find($reference);
        if (! $enrollment || in_array($enrollment->status, CourseEnrollmentStatus::finalCases(), true)) {
            return $none;
        }
        if (($session['client_reference_id'] ?? null) !== $enrollment->id
            || ! is_string($session['id'] ?? null)
            || ($enrollment->stripe_session_id && $enrollment->stripe_session_id !== $session['id'])) {
            return $none;
        }
        $enrollment->stripe_session_id = $session['id'];
        $isPaid = ($session['payment_status'] ?? '') === 'paid';

        if (($session['amount_total'] ?? null) !== $enrollment->amount_cents
            || strtoupper($session['currency'] ?? '') !== $enrollment->currency) {
            $wasUnderReview = $enrollment->status === CourseEnrollmentStatus::PaymentReview;
            $enrollment->status = CourseEnrollmentStatus::PaymentReview;
            $enrollment->save();

            return $wasUnderReview ? $none : [...$none, 'alert' => 'le montant payé pour une prépa examen ne correspond pas au prix'];
        }
        if ($enrollment->status === CourseEnrollmentStatus::PaymentReview) {
            if ($isPaid && $enrollment->paid_at === null) {
                $enrollment->paid_at = now();
            }
            $enrollment->save();

            return $none;
        }

        if ($isPaid) {
            $enrollment->paid_at ??= now();
            $enrollment->status = $this->seatStillAvailable($enrollment)
                ? CourseEnrollmentStatus::Confirmed
                : CourseEnrollmentStatus::PaymentReview;
            $enrollment->save();

            return $enrollment->status === CourseEnrollmentStatus::Confirmed
                ? [...$none, 'confirmed' => $enrollment]
                : [...$none, 'refundable' => $enrollment];
        }

        if (($eventType === 'checkout.session.expired' && ($session['status'] ?? '') === 'expired'
            && $enrollment->status === CourseEnrollmentStatus::Pending)
            || ($eventType === 'checkout.session.async_payment_failed'
                && in_array($enrollment->status, [CourseEnrollmentStatus::Pending, CourseEnrollmentStatus::Processing], true))) {
            $enrollment->status = CourseEnrollmentStatus::Expired;
        } elseif (($session['status'] ?? '') === 'complete' && $enrollment->status === CourseEnrollmentStatus::Pending) {
            $enrollment->status = CourseEnrollmentStatus::Processing;
        }
        $enrollment->save();

        return $none;
    }

    /** The seat held during the payment window, or a free one if the hold expired; never once the group has started. */
    private function seatStillAvailable(ExamEnrollment $enrollment): bool
    {
        $cohort = ExamCohort::query()->lockForUpdate()->findOrFail($enrollment->exam_cohort_id);
        if ($cohort->isCancelled() || $cohort->hasStarted()) {
            return false;
        }
        if ($enrollment->status === CourseEnrollmentStatus::Processing
            || ($enrollment->status === CourseEnrollmentStatus::Pending && $enrollment->expires_at->isFuture())) {
            return true;
        }
        $taken = ExamEnrollment::query()->where('exam_cohort_id', $cohort->id)
            ->whereKeyNot($enrollment->id)->holdingSeat()->count();

        return $taken < $cohort->capacity;
    }

    private function refundLatePayment(ExamEnrollment $enrollment, mixed $paymentIntent): void
    {
        try {
            if (! is_string($paymentIntent)) {
                throw new RuntimeException('No payment intent on the Checkout Session.');
            }
            $this->gateway->refund($enrollment, $paymentIntent);
        } catch (Throwable $exception) {
            report($exception);
            $this->alert->handle(null, 'un paiement de prépa examen est arrivé alors que le groupe était complet ou commencé, et son remboursement automatique a échoué. Rembourse l’élève (inscription examen '.$enrollment->id.').');

            return;
        }
        $refunded = ExamEnrollment::query()->whereKey($enrollment->id)
            ->where('status', CourseEnrollmentStatus::PaymentReview)
            ->update(['status' => CourseEnrollmentStatus::Refunded, 'refunded_cents' => $enrollment->amount_cents]);
        if ($refunded > 0) {
            $enrollment->refresh()->load(['cohort', 'user'])->user->notify(new ExamEnrollmentRefunded($enrollment));
        }
    }
}
