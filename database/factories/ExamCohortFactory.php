<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\CourseFormat;
use App\Enums\CourseLevel;
use App\Enums\ExamPace;
use App\Enums\ExamProvider;
use App\Enums\ExamScope;
use App\Models\ExamCohort;
use App\Services\ExamCatalog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExamCohort>
 */
final class ExamCohortFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsAt = now()->addWeeks(3)->setTime(10, 0);

        return [
            'provider' => ExamProvider::Goethe,
            'level' => CourseLevel::B1,
            'scope' => ExamScope::Full,
            'format' => CourseFormat::Group,
            'pace' => ExamPace::Regular,
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->addWeeks(6),
            'capacity' => 6,
            'price_cents' => app(ExamCatalog::class)->priceCents(ExamProvider::Goethe, CourseLevel::B1, ExamScope::Full, CourseFormat::Group),
            'currency' => 'EUR',
            'meeting_url' => null,
            'is_published' => true,
        ];
    }
}
