<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\CourseEnrollmentStatus;
use App\Models\ExamSession;
use App\Models\User;
use App\Notifications\ExamSessionNotesShared;
use Illuminate\Support\Facades\Notification;

/**
 * The teacher writes what an exam preparation session covered and the homework. Confirmed students are emailed
 * whenever the text changes and something is left to read.
 */
final readonly class UpdateExamSessionNotes
{
    /** @param array{summary: ?string, homework: ?string} $notes */
    public function handle(ExamSession $session, array $notes): ExamSession
    {
        $session->update($notes);

        if ($session->wasChanged(['summary', 'homework']) && ($session->summary !== null || $session->homework !== null)) {
            $students = User::query()->whereHas('examEnrollments', fn ($query) => $query
                ->where('exam_cohort_id', $session->exam_cohort_id)
                ->where('status', CourseEnrollmentStatus::Confirmed))->get();

            Notification::send($students, new ExamSessionNotesShared($session));
        }

        return $session;
    }
}
