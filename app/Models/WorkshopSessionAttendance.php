<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CourseAttendanceStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Whether one student attended one workshop session, recorded by the teacher after the class. */
#[Fillable(['workshop_session_id', 'workshop_enrollment_id', 'status'])]
final class WorkshopSessionAttendance extends Model
{
    protected function casts(): array
    {
        return ['status' => CourseAttendanceStatus::class];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(WorkshopSession::class, 'workshop_session_id');
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(WorkshopEnrollment::class, 'workshop_enrollment_id');
    }
}
