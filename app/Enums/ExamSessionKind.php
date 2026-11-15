<?php

declare(strict_types=1);

namespace App\Enums;

enum ExamSessionKind: string
{
    case Training = 'training';
    case Mock = 'mock';

    public function label(): string
    {
        return match ($this) {
            self::Training => 'Entraînement',
            self::Mock => 'Examen blanc',
        };
    }
}
