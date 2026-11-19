<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\CourseEnrollmentStatus;
use App\Models\User;
use App\Models\WorkshopSession;
use App\Notifications\WorkshopSessionNotesShared;
use Illuminate\Support\Facades\Notification;

/**
 * The teacher writes what a workshop session covered and the homework. Confirmed students are emailed
 * whenever the text changes and something is left to read.
 */
final readonly class UpdateWorkshopSessionNotes
{
    /** @param array{summary: ?string, homework: ?string} $notes */
    public function handle(WorkshopSession $session, array $notes): WorkshopSession
    {
        $session->update($notes);

        if ($session->wasChanged(['summary', 'homework']) && ($session->summary !== null || $session->homework !== null)) {
            $students = User::query()->whereHas('workshopEnrollments', fn ($query) => $query
                ->where('workshop_cohort_id', $session->workshop_cohort_id)
                ->where('status', CourseEnrollmentStatus::Confirmed))->get();

            Notification::send($students, new WorkshopSessionNotesShared($session));
        }

        return $session;
    }
}
