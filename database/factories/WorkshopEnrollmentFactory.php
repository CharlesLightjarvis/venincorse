<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\CourseEnrollmentStatus;
use App\Models\User;
use App\Models\WorkshopCohort;
use App\Models\WorkshopEnrollment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkshopEnrollment>
 */
final class WorkshopEnrollmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'workshop_cohort_id' => WorkshopCohort::factory(),
            'status' => CourseEnrollmentStatus::Pending,
            'goal' => 'Être plus à l’aise avec les cas',
            'timezone' => 'Europe/Paris',
            'amount_cents' => 18000,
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
