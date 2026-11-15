<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\CourseEnrollmentStatus;
use App\Models\ExamCohort;
use App\Models\ExamEnrollment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A student joins an exam preparation group: one seat is held for them while they pay. The group row is locked,
 * so two students can never take the last seat at once. Coming back to the same group reuses the unpaid attempt.
 */
final readonly class CreateExamEnrollment
{
    /** @param array{goal: string, exam_date: ?string, timezone: string, early_start: bool} $data */
    public function handle(User $user, ExamCohort $cohort, array $data): ExamEnrollment
    {
        return DB::transaction(function () use ($user, $cohort, $data): ExamEnrollment {
            $cohort = ExamCohort::query()->lockForUpdate()->findOrFail($cohort->id);
            $existing = ExamEnrollment::query()->lockForUpdate()
                ->where('user_id', $user->id)
                ->where('exam_cohort_id', $cohort->id)
                ->holdingSeat()
                ->first();

            if ($existing && $existing->status !== CourseEnrollmentStatus::Pending) {
                throw ValidationException::withMessages(['cohort_id' => __('exams.already_enrolled', [], 'fr')]);
            }
            if (! $existing && ! $cohort->isBookable()) {
                throw ValidationException::withMessages(['cohort_id' => __('exams.cohort_unavailable', [], 'fr')]);
            }
            $attributes = [
                'goal' => trim($data['goal']),
                'exam_date' => $data['exam_date'],
                'timezone' => $data['timezone'],
                'terms_accepted_at' => now(),
                'terms_version' => config('trials.terms_version'),
                'early_start_requested_at' => $data['early_start'] ? now() : null,
            ];
            if ($existing) {
                $existing->update($existing->checkout_started_at === null
                    ? [...$attributes, 'expires_at' => now()->addMinutes((int) config('exams.hold_minutes'))]
                    : $attributes);

                return $existing;
            }

            return ExamEnrollment::query()->create([
                ...$attributes,
                'user_id' => $user->id,
                'exam_cohort_id' => $cohort->id,
                'status' => CourseEnrollmentStatus::Pending,
                'amount_cents' => $cohort->price_cents,
                'currency' => $cohort->currency,
                'expires_at' => now()->addMinutes((int) config('exams.hold_minutes')),
            ]);
        }, 5);
    }
}
