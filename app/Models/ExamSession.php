<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ExamSessionKind;
use Carbon\CarbonImmutable;
use Database\Factories\ExamSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['exam_cohort_id', 'position', 'kind', 'starts_at', 'duration_minutes', 'meeting_url', 'summary', 'homework', 'cancelled_at', 'cancellation_reason'])]
final class ExamSession extends Model
{
    /** @use HasFactory<ExamSessionFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'kind' => ExamSessionKind::class,
            'starts_at' => 'immutable_datetime',
            'position' => 'integer',
            'duration_minutes' => 'integer',
            'cancelled_at' => 'immutable_datetime',
        ];
    }

    public function endsAt(): CarbonImmutable
    {
        return $this->starts_at->addMinutes($this->duration_minutes);
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    public function cohort(): BelongsTo
    {
        return $this->belongsTo(ExamCohort::class, 'exam_cohort_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(ExamSessionAttendance::class);
    }
}
