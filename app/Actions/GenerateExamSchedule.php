<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\ExamPace;
use App\Enums\ExamSessionKind;
use Carbon\CarbonImmutable;

/**
 * Lays the given sessions (training first, mock exams last) on the pace's weekdays, at the chosen hour in the
 * school's time zone, skipping the days off. Used when a preparation group is created and when it is replanned.
 */
final readonly class GenerateExamSchedule
{
    /**
     * @param  list<ExamSessionKind>  $kinds
     * @param  list<string>  $skippedDates
     * @return list<array{kind: ExamSessionKind, starts_at: CarbonImmutable, duration_minutes: int}>
     */
    public function handle(array $kinds, ExamPace $pace, string $startsOn, int $startHour, array $skippedDates = []): array
    {
        $minutes = (int) config('exams.session_minutes');
        $day = CarbonImmutable::parse($startsOn, (string) config('trials.timezone'))->startOfDay();
        $sessions = [];

        while (count($sessions) < count($kinds)) {
            if (in_array($day->dayOfWeekIso, $pace->weekdays(), true) && ! in_array($day->toDateString(), $skippedDates, true)) {
                $sessions[] = [
                    'kind' => $kinds[count($sessions)],
                    'starts_at' => $day->setTime($startHour, 0)->utc(),
                    'duration_minutes' => $minutes,
                ];
            }
            $day = $day->addDay();
        }

        return $sessions;
    }
}
