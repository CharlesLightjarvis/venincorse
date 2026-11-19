<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\WorkshopCohort;
use App\Models\WorkshopSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkshopSession>
 */
final class WorkshopSessionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workshop_cohort_id' => WorkshopCohort::factory(),
            'position' => 1,
            'starts_at' => now()->addWeeks(3)->setTime(18, 0),
            'duration_minutes' => 90,
        ];
    }
}
