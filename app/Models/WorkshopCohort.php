<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CourseFormat;
use App\Enums\CourseLevel;
use App\Enums\WorkshopTheme;
use Database\Factories\WorkshopCohortFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A workshop group: one theme at one level, a short weekly series of sessions, and its price. */
#[Fillable(['theme', 'level', 'format', 'starts_at', 'ends_at', 'capacity', 'price_cents', 'currency', 'meeting_url', 'is_published', 'cancelled_at', 'cancellation_reason'])]
final class WorkshopCohort extends Model
{
    /** @use HasFactory<WorkshopCohortFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'theme' => WorkshopTheme::class,
            'level' => CourseLevel::class,
            'format' => CourseFormat::class,
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'capacity' => 'integer',
            'price_cents' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    /** "Sprechen A2" */
    public function title(): string
    {
        return $this->theme->label().' '.strtoupper($this->level->value);
    }

    public function hasStarted(): bool
    {
        return $this->starts_at->isPast();
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    public function seatsLeft(): int
    {
        $taken = $this->taken_seats ?? $this->enrollments()->holdingSeat()->count();

        return max(0, $this->capacity - (int) $taken);
    }

    public function isBookable(): bool
    {
        return $this->is_published && ! $this->isCancelled() && ! $this->hasStarted() && $this->seatsLeft() > 0;
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(WorkshopEnrollment::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(WorkshopSession::class)->orderBy('position');
    }
}
