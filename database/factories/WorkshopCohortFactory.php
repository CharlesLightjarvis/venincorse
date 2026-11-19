<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\CourseFormat;
use App\Enums\CourseLevel;
use App\Enums\WorkshopTheme;
use App\Models\WorkshopCohort;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkshopCohort>
 */
final class WorkshopCohortFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsAt = now()->addWeeks(3)->setTime(18, 0);

        return [
            'theme' => WorkshopTheme::Grammar,
            'level' => CourseLevel::B1,
            'format' => CourseFormat::Group,
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->addWeeks(5),
            'capacity' => 6,
            'price_cents' => 18000,
            'currency' => 'EUR',
            'meeting_url' => null,
            'is_published' => true,
        ];
    }
}
