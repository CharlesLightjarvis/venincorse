<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\CourseLevel;
use App\Enums\WorkshopTheme;
use App\Models\WorkshopManual;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkshopManual>
 */
final class WorkshopManualFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'theme' => WorkshopTheme::Grammar,
            'level' => CourseLevel::B1,
            'path' => 'workshop-manuals/'.fake()->uuid().'.pdf',
            'original_name' => 'support.pdf',
            'size' => 1024,
        ];
    }
}
