<?php

declare(strict_types=1);

namespace App\Enums;

/** What a workshop works on: a grammar pack, or one skill practised in short sessions. */
enum WorkshopTheme: string
{
    case Grammar = 'grammar';
    case Sprechen = 'sprechen';
    case Schreiben = 'schreiben';
    case Wortschatz = 'wortschatz';

    public function label(): string
    {
        return match ($this) {
            self::Grammar => 'Grammaire',
            self::Sprechen => 'Sprechen',
            self::Schreiben => 'Schreiben',
            self::Wortschatz => 'Wortschatz',
        };
    }

    /** A grammar pack follows its level's programme, so its number of sessions is fixed. */
    public function hasFixedSessions(): bool
    {
        return $this === self::Grammar;
    }

    public function durationMinutes(): int
    {
        return (int) config("workshops.themes.{$this->value}.duration_minutes");
    }
}
