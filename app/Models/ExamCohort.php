<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CourseFormat;
use App\Enums\CourseLevel;
use App\Enums\ExamPace;
use App\Enums\ExamProvider;
use App\Enums\ExamScope;
use Database\Factories\ExamCohortFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A preparation group for one certificate, level and set of parts, with its schedule and price. */
#[Fillable(['provider', 'level', 'scope', 'format', 'pace', 'starts_at', 'ends_at', 'capacity', 'price_cents', 'currency', 'meeting_url', 'is_published', 'cancelled_at', 'cancellation_reason'])]
final class ExamCohort extends Model
{
    /** @use HasFactory<ExamCohortFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'provider' => ExamProvider::class,
            'level' => CourseLevel::class,
            'scope' => ExamScope::class,
            'format' => CourseFormat::class,
            'pace' => ExamPace::class,
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'capacity' => 'integer',
            'price_cents' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    /** "Goethe-Institut B1 · Préparation complète" */
    public function title(): string
    {
        return $this->provider->label().' '.strtoupper($this->level->value).' · '.$this->scope->label();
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
        return $this->hasMany(ExamEnrollment::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(ExamSession::class)->orderBy('position');
    }
}
