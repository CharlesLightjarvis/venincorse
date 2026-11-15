<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\CourseEnrollmentStatus;
use App\Models\ExamCohort;
use App\Notifications\ExamEnrollmentCancelled;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * The school closes an exam preparation group for good: future sessions are cancelled, confirmed students are fully
 * refunded and emailed, unpaid holds are released. A refund that Stripe refuses leaves that student enrolled so the
 * teacher can retry from the enrollments tab; the group itself is already cancelled.
 */
final readonly class CancelExamCohort
{
    public function __construct(
        private CreateExamEnrollmentCancellation $cancelEnrollment,
        private CreateTrialPaymentAlert $alert,
    ) {}

    /** @return array{cancelled: int, released: int, failed: list<string>} */
    public function handle(ExamCohort $cohort, string $reason): array
    {
        $cohort = DB::transaction(function () use ($cohort, $reason): ExamCohort {
            $cohort = ExamCohort::query()->lockForUpdate()->findOrFail($cohort->id);
            if ($cohort->isCancelled()) {
                throw ValidationException::withMessages(['cohort' => __('courses.cohort_already_cancelled', [], 'fr')]);
            }
            $cohort->update(['cancelled_at' => now(), 'cancellation_reason' => $reason, 'is_published' => false]);
            $cohort->sessions()->where('starts_at', '>', now())->whereNull('cancelled_at')
                ->update(['cancelled_at' => now(), 'cancellation_reason' => $reason]);

            return $cohort;
        });

        $cancelled = 0;
        $released = 0;
        $failed = [];
        $enrollments = $cohort->enrollments()->with(['user', 'cohort'])
            ->whereIn('status', [
                CourseEnrollmentStatus::Pending,
                CourseEnrollmentStatus::Processing,
                CourseEnrollmentStatus::Confirmed,
                CourseEnrollmentStatus::PaymentReview,
            ])
            ->get();

        foreach ($enrollments as $enrollment) {
            if ($enrollment->status === CourseEnrollmentStatus::Processing) {
                $failed[] = $enrollment->user->name.' (paiement en cours)';

                continue;
            }
            if ($enrollment->status === CourseEnrollmentStatus::Pending) {
                $enrollment->update(['status' => CourseEnrollmentStatus::Expired, 'cancelled_at' => now(), 'cancellation_reason' => $reason]);
                $enrollment->user->notify(new ExamEnrollmentCancelled($enrollment->refresh(), 0));
                $released++;

                continue;
            }
            try {
                $this->cancelEnrollment->handle($enrollment, max(0, $enrollment->paidCents() - $enrollment->refunded_cents), $reason);
                $cancelled++;
            } catch (Throwable $exception) {
                report($exception);
                $failed[] = $enrollment->user->name;
            }
        }

        if ($failed !== []) {
            $this->alert->handle(null, 'l’annulation de la prépa '.$cohort->title().' (groupe '.$cohort->id.') n’a pas pu aboutir pour : '
                .implode(', ', $failed).'. Vérifie leurs remboursements depuis Stripe.');
        }

        return ['cancelled' => $cancelled, 'released' => $released, 'failed' => $failed];
    }
}
