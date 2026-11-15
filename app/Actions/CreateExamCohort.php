<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\CourseFormat;
use App\Enums\CourseLevel;
use App\Enums\ExamPace;
use App\Enums\ExamProvider;
use App\Enums\ExamScope;
use App\Models\ExamCohort;
use App\Services\ExamCatalog;
use Illuminate\Support\Facades\DB;

/**
 * The teacher opens an exam preparation group: its training sessions then its mock exams are laid out from the
 * start date on the pace's weekdays, at the chosen hour in the school's time zone, skipping the days off. The price
 * and the number of sessions come from the catalog at creation.
 */
final readonly class CreateExamCohort
{
    public function __construct(
        private ExamCatalog $catalog,
        private GenerateExamSchedule $schedule,
    ) {}

    /**
     * @param  array{provider: ExamProvider, level: CourseLevel, scope: ExamScope, format: CourseFormat, pace: ExamPace, starts_on: string, start_hour: int, capacity: int, skipped_dates: list<string>}  $data
     */
    public function handle(array $data): ExamCohort
    {
        $sessions = $this->schedule->handle(
            $this->catalog->sessionKinds($data['level'], $data['scope']),
            $data['pace'],
            $data['starts_on'],
            $data['start_hour'],
            $data['skipped_dates'],
        );
        $last = end($sessions);

        return DB::transaction(function () use ($data, $sessions, $last): ExamCohort {
            $cohort = ExamCohort::query()->create([
                'provider' => $data['provider'],
                'level' => $data['level'],
                'scope' => $data['scope'],
                'format' => $data['format'],
                'pace' => $data['pace'],
                'starts_at' => $sessions[0]['starts_at'],
                'ends_at' => $last['starts_at']->addMinutes($last['duration_minutes']),
                'capacity' => $data['format'] === CourseFormat::Solo ? 1 : $data['capacity'],
                'price_cents' => $this->catalog->priceCents($data['provider'], $data['level'], $data['scope'], $data['format']),
                'currency' => config('exams.currency'),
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
