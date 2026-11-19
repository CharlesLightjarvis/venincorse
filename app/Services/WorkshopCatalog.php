<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CourseFormat;
use App\Enums\CourseLevel;
use App\Enums\WorkshopTheme;

/** The number of sessions and the price of each workshop, from config/workshops.php. */
final readonly class WorkshopCatalog
{
    /** A grammar pack has its level's number of sessions; a practice workshop the number the teacher chose. */
    public function sessionCount(WorkshopTheme $theme, CourseLevel $level, int $requested = 1): int
    {
        return $theme->hasFixedSessions()
            ? (int) config("workshops.themes.{$theme->value}.sessions.{$level->value}")
            : max(1, min($requested, (int) config('workshops.max_sessions')));
    }

    public function priceCents(WorkshopTheme $theme, CourseLevel $level, CourseFormat $format, int $sessions): int
    {
        return $theme->hasFixedSessions()
            ? (int) config("workshops.themes.{$theme->value}.pack_cents.{$level->value}.{$format->value}")
            : (int) config("workshops.themes.{$theme->value}.session_cents.{$format->value}") * $sessions;
    }

    /**
     * Every combination with its price, for the enrollment funnel and the teacher's form. A practice workshop is
     * priced per session (`fixed_sessions` is null), a grammar pack for its whole series.
     *
     * @return list<array{theme: string, level: string, format: string, fixed_sessions: ?int, price_cents: int, duration_minutes: int}>
     */
    public function packages(): array
    {
        $packages = [];
        foreach (WorkshopTheme::cases() as $theme) {
            foreach (CourseLevel::cases() as $level) {
                foreach (CourseFormat::cases() as $format) {
                    $packages[] = [
                        'theme' => $theme->value,
                        'level' => $level->value,
                        'format' => $format->value,
                        'fixed_sessions' => $theme->hasFixedSessions() ? $this->sessionCount($theme, $level) : null,
                        'price_cents' => $this->priceCents($theme, $level, $format, 1),
                        'duration_minutes' => $theme->durationMinutes(),
                    ];
                }
            }
        }

        return $packages;
    }
}
