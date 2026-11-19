<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\CourseFormat;
use App\Enums\CourseLevel;
use App\Enums\WorkshopTheme;
use App\Models\WorkshopCohort;
use App\Services\WorkshopCatalog;
use Illuminate\Support\Facades\DB;

/**
 * The teacher opens a workshop group: its sessions are laid one a week from the start date, at the chosen hour in
 * the school's time zone, skipping the days off. The number of sessions and the price come from the catalog.
 */
final readonly class CreateWorkshopCohort
{
    public function __construct(
        private WorkshopCatalog $catalog,
        private GenerateWorkshopSchedule $schedule,
    ) {}

    /**
     * @param  array{theme: WorkshopTheme, level: CourseLevel, format: CourseFormat, sessions: int, starts_on: string, start_hour: int, capacity: int, skipped_dates: list<string>}  $data
     */
    public function handle(array $data): WorkshopCohort
    {
        $count = $this->catalog->sessionCount($data['theme'], $data['level'], $data['sessions']);
        $sessions = $this->schedule->handle(
            $count,
            $data['theme']->durationMinutes(),
            $data['starts_on'],
            $data['start_hour'],
            $data['skipped_dates'],
        );
        $last = end($sessions);

        return DB::transaction(function () use ($data, $sessions, $last, $count): WorkshopCohort {
            $cohort = WorkshopCohort::query()->create([
                'theme' => $data['theme'],
                'level' => $data['level'],
                'format' => $data['format'],
                'starts_at' => $sessions[0]['starts_at'],
                'ends_at' => $last['starts_at']->addMinutes($last['duration_minutes']),
                'capacity' => $data['format'] === CourseFormat::Solo ? 1 : $data['capacity'],
                'price_cents' => $this->catalog->priceCents($data['theme'], $data['level'], $data['format'], $count),
                'currency' => config('workshops.currency'),
                'is_published' => true,
            ]);
            $cohort->sessions()->createMany(array_map(fn (array $session, int $index): array => [
                'position' => $index + 1,
                ...$session,
            ], $sessions, array_keys($sessions)));

            return $cohort;
        });
    }
}
