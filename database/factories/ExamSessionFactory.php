<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ExamSessionKind;
use App\Models\ExamCohort;
use App\Models\ExamSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExamSession>
 */
final class ExamSessionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'exam_cohort_id' => ExamCohort::factory(),
            'position' => 1,
            'kind' => ExamSessionKind::Training,
            'starts_at' => now()->addWeeks(3)->setTime(10, 0),
            'duration_minutes' => 90,
        ];
    }
}
