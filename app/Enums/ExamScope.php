<?php

declare(strict_types=1);

namespace App\Enums;

/** Which parts of the certificate the preparation covers. */
enum ExamScope: string
{
    case Full = 'full';
    case Written = 'written';
    case Oral = 'oral';

    public function label(): string
    {
        return match ($this) {
            self::Full => 'Préparation complète',
            self::Written => 'Écrit · Schriftlich',
            self::Oral => 'Oral · Mündlich',
        };
    }
}
