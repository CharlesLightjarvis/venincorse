<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\CourseEnrollmentStatus;
use App\Enums\ExamPace;
use App\Models\ExamCohort;
use App\Models\ExamSession;
use App\Models\User;
use App\Notifications\ExamScheduleChanged;
use App\Services\ExamCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * The teacher replans the rest of a preparation group: the sessions already started stay as history, the sessions
 * still due (training first, mock exams last) are laid out again from the chosen date on the new pace, and every
 * confirmed student is emailed the new plan.
 */
final readonly class UpdateExamCohortSchedule
{
    public function __construct(
        private ExamCatalog $catalog,
        private GenerateExamSchedule $schedule,
    ) {}

    /** @param array{pace: ExamPace, starts_on: string, start_hour: int, skipped_dates: list<string>} $data */
    public function handle(ExamCohort $cohort, array $data): ExamCohort
    {
        return DB::transaction(function () use ($cohort, $data): ExamCohort {
            $cohort = ExamCohort::query()->lockForUpdate()->findOrFail($cohort->id);
            if ($cohort->isCancelled()) {
                throw ValidationException::withMessages(['starts_on' => __('courses.schedule_locked', [], 'fr')]);
            }

            $past = $cohort->sessions()->where('starts_at', '<=', now())->get();
            $done = $past->filter(fn (ExamSession $session): bool => ! $session->isCancelled())->count();
            $remaining = array_slice($this->catalog->sessionKinds($cohort->level, $cohort->scope), $done);
            if ($remaining === []) {
                throw ValidationException::withMessages(['starts_on' => __('courses.schedule_complete', [], 'fr')]);
            }

            $sessions = $this->schedule->handle($remaining, $data['pace'], $data['starts_on'], $data['start_hour'], $data['skipped_dates']);
            if (! $sessions[0]['starts_at']->isFuture()) {
                throw ValidationException::withMessages(['starts_on' => __('courses.schedule_starts_on_invalid', [], 'fr')]);
            }

            $cohort->sessions()->where('starts_at', '>', now())->delete();
            $position = (int) $past->max('position');
            $cohort->sessions()->createMany(array_map(function (array $session) use (&$position): array {
                $position++;

                return ['position' => $position, ...$session];
            }, $sessions));

            $first = $cohort->sessions()->reorder('starts_at')->first();
            $last = $cohort->sessions()->reorder('starts_at', 'desc')->first();
            $cohort->update([
                'pace' => $data['pace'],
                'starts_at' => $first?->starts_at ?? $cohort->starts_at,
                'ends_at' => $last?->endsAt() ?? $cohort->ends_at,
            ]);

            $students = User::query()->whereHas('examEnrollments', fn ($query) => $query
                ->where('exam_cohort_id', $cohort->id)
                ->where('status', CourseEnrollmentStatus::Confirmed))->get();
            Notification::send($students, new ExamScheduleChanged($cohort->refresh()));

            return $cohort;
        });
    }
}
