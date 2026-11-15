<?php

declare(strict_types=1);

namespace App\Enums;

/** The institute whose certificate the preparation trains for. */
enum ExamProvider: string
{
    case Goethe = 'goethe';
    case Osd = 'osd';
    case Telc = 'telc';

    public function label(): string
    {
        return match ($this) {
            self::Goethe => 'Goethe-Institut',
            self::Osd => 'ÖSD',
            self::Telc => 'TELC',
        };
    }
}
