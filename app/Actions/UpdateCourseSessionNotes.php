<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\CourseEnrollmentStatus;
use App\Models\CourseSession;
use App\Models\User;
use App\Notifications\CourseSessionNotesShared;
use Illuminate\Support\Facades\Notification;

/**
 * The teacher writes what a session covered and the homework. Confirmed students are emailed whenever the text
 * changes and something is left to read; clearing the notes or saving them unchanged sends nothing.
 */
final readonly class UpdateCourseSessionNotes
{
    /** @param array{summary: ?string, homework: ?string} $notes */
    public function handle(CourseSession $session, array $notes): CourseSession
    {
        $session->update($notes);

        if ($session->wasChanged(['summary', 'homework']) && ($session->summary !== null || $session->homework !== null)) {
            $students = User::query()->whereHas('courseEnrollments', fn ($query) => $query
                ->where('course_cohort_id', $session->course_cohort_id)
                ->where('status', CourseEnrollmentStatus::Confirmed))->get();

            Notification::send($students, new CourseSessionNotesShared($session));
        }

        return $session;
    }
}
