<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\CourseEnrollmentStatus;
use App\Models\ExamSession;
use App\Models\User;
use App\Notifications\ExamSessionCancelled;
use App\Notifications\ExamSessionRescheduled;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * The teacher changes one exam preparation session: its own visio link, its date and hour, or cancels it. Confirmed
 * students are emailed when a future session moves or is cancelled. Past sessions keep their history.
 */
final readonly class UpdateExamSession
{
    /**
     * @param  array{meeting_url?: ?string, starts_at?: CarbonImmutable, is_cancelled?: bool, cancellation_reason?: ?string}  $changes
     */
    public function handle(ExamSession $session, array $changes): ExamSession
    {
        return DB::transaction(function () use ($session, $changes): ExamSession {
            $session = ExamSession::query()->lockForUpdate()->findOrFail($session->id);
            $session->loadMissing('cohort');
            $previousStartsAt = $session->starts_at;
            $wasCancelled = $session->isCancelled();
            $rescheduled = array_key_exists('starts_at', $changes) && ! $session->starts_at->equalTo($changes['starts_at']);
            $cancelled = ($changes['is_cancelled'] ?? false) === true;

            $attributes = [];
            if (array_key_exists('meeting_url', $changes)) {
                $attributes['meeting_url'] = $changes['meeting_url'];
            }
            if ($rescheduled) {
                $attributes['starts_at'] = $changes['starts_at'];
            }
            if (array_key_exists('is_cancelled', $changes)) {
                $attributes['cancelled_at'] = $cancelled ? ($session->cancelled_at ?? now()) : null;
                $attributes['cancellation_reason'] = $cancelled ? $changes['cancellation_reason'] : null;
            }
            if ($attributes !== []) {
                $session->update($attributes);
            }

            $first = $session->cohort->sessions()->reorder('starts_at')->first();
            $last = $session->cohort->sessions()->reorder('starts_at', 'desc')->first();
            if ($first && $last) {
                $session->cohort->update(['starts_at' => $first->starts_at, 'ends_at' => $last->endsAt()]);
            }

            if ($cancelled && ! $wasCancelled) {
                Notification::send($this->confirmedStudents($session), new ExamSessionCancelled($session->refresh()));
            } elseif ($rescheduled && ! $session->isCancelled()) {
                Notification::send($this->confirmedStudents($session), new ExamSessionRescheduled($session->refresh(), $previousStartsAt));
            }

            return $session->refresh();
        });
    }

    /** @return Collection<int, User> */
    private function confirmedStudents(ExamSession $session): Collection
    {
        return User::query()->whereHas('examEnrollments', fn ($query) => $query
            ->where('exam_cohort_id', $session->exam_cohort_id)
            ->where('status', CourseEnrollmentStatus::Confirmed))->get();
    }
}
