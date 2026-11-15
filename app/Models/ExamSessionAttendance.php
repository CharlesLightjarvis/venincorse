<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CourseAttendanceStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Whether one student attended one exam preparation session, recorded by the teacher after the class. */
#[Fillable(['exam_session_id', 'exam_enrollment_id', 'status'])]
final class ExamSessionAttendance extends Model
{
    protected function casts(): array
    {
        return ['status' => CourseAttendanceStatus::class];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(ExamSession::class, 'exam_session_id');
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(ExamEnrollment::class, 'exam_enrollment_id');
    }
}
