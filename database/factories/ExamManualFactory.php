<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\CourseLevel;
use App\Enums\ExamProvider;
use App\Models\ExamManual;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExamManual>
 */
final class ExamManualFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'provider' => ExamProvider::Goethe,
            'level' => CourseLevel::B1,
            'type' => 'uebungsbuch',
            'path' => 'exam-manuals/'.fake()->uuid().'.pdf',
            'original_name' => 'manuel.pdf',
            'size' => 1024,
        ];
    }
}
