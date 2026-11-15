<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\CourseAttendanceStatus;
use App\Models\ExamSession;
use App\Models\ExamSessionAttendance;
use Illuminate\Support\Facades\DB;

/** The teacher records who attended an exam preparation session; the list replaces the previous call. */
final readonly class RecordExamSessionAttendance
{
    /** @param array<string, CourseAttendanceStatus> $attendances */
    public function handle(ExamSession $session, array $attendances): void
    {
        DB::transaction(function () use ($session, $attendances): void {
            foreach ($attendances as $enrollmentId => $status) {
                ExamSessionAttendance::query()->updateOrCreate(
                    ['exam_session_id' => $session->id, 'exam_enrollment_id' => $enrollmentId],
                    ['status' => $status],
                );
            }
            $session->attendances()->whereNotIn('exam_enrollment_id', array_keys($attendances))->delete();
        });
    }
}
