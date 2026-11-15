<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CourseFormat;
use App\Enums\CourseLevel;
use App\Enums\ExamProvider;
use App\Enums\ExamScope;
use App\Enums\ExamSessionKind;

/** The price and the number of sessions of each exam preparation, from config/exams.php. */
final readonly class ExamCatalog
{
    public function priceCents(ExamProvider $provider, CourseLevel $level, ExamScope $scope, CourseFormat $format): int
    {
        $base = (int) config("exams.prices.base_cents.{$level->value}.{$format->value}");
        $extra = (int) config("exams.prices.provider_extra_cents.{$provider->value}.{$format->value}");

        return (int) round(($base + $extra) * (float) config("exams.prices.scope_ratio.{$scope->value}"));
    }

    public function trainingSessions(CourseLevel $level, ExamScope $scope): int
    {
        return (int) ceil((int) config("exams.training_sessions.{$level->value}") * (float) config("exams.scope_training_ratio.{$scope->value}"));
    }

    public function mockSessions(CourseLevel $level, ExamScope $scope): int
    {
        return $scope === ExamScope::Full && in_array($level, [CourseLevel::B1, CourseLevel::B2], true)
            ? (int) config('exams.mock_sessions.full_b1_b2')
            : (int) config('exams.mock_sessions.default');
    }

    /**
     * The sessions of a preparation in order: the training ones, then the mock exams.
     *
     * @return list<ExamSessionKind>
     */
    public function sessionKinds(CourseLevel $level, ExamScope $scope): array
    {
        return [
            ...array_fill(0, $this->trainingSessions($level, $scope), ExamSessionKind::Training),
            ...array_fill(0, $this->mockSessions($level, $scope), ExamSessionKind::Mock),
        ];
    }

    /**
     * Every combination with its price and volume, for the enrollment funnel and the teacher's form.
     *
     * @return list<array{provider: string, level: string, scope: string, format: string, price_cents: int, training_sessions: int, mock_sessions: int}>
     */
    public function packages(): array
    {
        $packages = [];
        foreach (ExamProvider::cases() as $provider) {
            foreach (CourseLevel::cases() as $level) {
                foreach (ExamScope::cases() as $scope) {
                    foreach (CourseFormat::cases() as $format) {
                        $packages[] = [
                            'provider' => $provider->value,
                            'level' => $level->value,
                            'scope' => $scope->value,
                            'format' => $format->value,
                            'price_cents' => $this->priceCents($provider, $level, $scope, $format),
                            'training_sessions' => $this->trainingSessions($level, $scope),
                            'mock_sessions' => $this->mockSessions($level, $scope),
                        ];
                    }
                }
            }
        }

        return $packages;
    }
}
