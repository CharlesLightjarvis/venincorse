<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\CourseEnrollmentStatus;
use App\Models\ExamCohort;
use App\Models\ExamEnrollment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExamEnrollment>
 */
final class ExamEnrollmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'exam_cohort_id' => ExamCohort::factory(),
            'status' => CourseEnrollmentStatus::Pending,
            'goal' => 'Obtenir mon B1 pour mon titre de séjour',
            'exam_date' => null,
            'timezone' => 'Europe/Paris',
            'amount_cents' => 45000,
            'currency' => 'EUR',
            'expires_at' => now()->addMinutes(45),
            'terms_accepted_at' => now(),
            'terms_version' => config('trials.terms_version'),
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn (): array => [
            'status' => CourseEnrollmentStatus::Confirmed,
            'paid_at' => now(),
            'stripe_session_id' => 'cs_test_'.fake()->unique()->bothify('????????'),
        ]);
    }
}
