<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\CourseAttendanceStatus;
use App\Models\WorkshopSession;
use App\Models\WorkshopSessionAttendance;
use Illuminate\Support\Facades\DB;

/** The teacher records who attended a workshop session; the list replaces the previous call. */
final readonly class RecordWorkshopSessionAttendance
{
    /** @param array<string, CourseAttendanceStatus> $attendances */
    public function handle(WorkshopSession $session, array $attendances): void
    {
        DB::transaction(function () use ($session, $attendances): void {
            foreach ($attendances as $enrollmentId => $status) {
                WorkshopSessionAttendance::query()->updateOrCreate(
                    ['workshop_session_id' => $session->id, 'workshop_enrollment_id' => $enrollmentId],
                    ['status' => $status],
                );
            }
            $session->attendances()->whereNotIn('workshop_enrollment_id', array_keys($attendances))->delete();
        });
    }
}
