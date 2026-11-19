<?php

declare(strict_types=1);

namespace App\Actions;

use Carbon\CarbonImmutable;

/**
 * Lays a workshop's sessions one a week, on the start date's weekday at the chosen hour in the school's time zone.
 * A day off pushes the series one more week.
 */
final readonly class GenerateWorkshopSchedule
{
    /**
     * @param  list<string>  $skippedDates
     * @return list<array{starts_at: CarbonImmutable, duration_minutes: int}>
     */
    public function handle(int $count, int $durationMinutes, string $startsOn, int $startHour, array $skippedDates = []): array
    {
        $day = CarbonImmutable::parse($startsOn, (string) config('trials.timezone'))->startOfDay();
        $sessions = [];

        while (count($sessions) < $count) {
            if (! in_array($day->toDateString(), $skippedDates, true)) {
                $sessions[] = [
                    'starts_at' => $day->setTime($startHour, 0)->utc(),
                    'duration_minutes' => $durationMinutes,
                ];
            }
            $day = $day->addWeek();
        }

        return $sessions;
    }
}
