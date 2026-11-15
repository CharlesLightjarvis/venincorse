<?php

declare(strict_types=1);

namespace App\Enums;

enum ExamPace: string
{
    case Regular = 'regular';
    case Intensive = 'intensive';

    public function label(): string
    {
        return match ($this) {
            self::Regular => 'Régulier',
            self::Intensive => 'Intensif',
        };
    }

    /** @return list<int> ISO weekdays (1 = Monday) of the sessions. */
    public function weekdays(): array
    {
        return config("exams.paces.{$this->value}.weekdays");
    }
}
