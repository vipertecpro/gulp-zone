<?php

declare(strict_types=1);

namespace App\Game;

/** The ways to play. Home's picker offers the playable ones; Battle waits for version 2. */
enum Mode: string
{
    case Levels = 'levels';
    case Timed = 'timed';
    case Battle = 'battle';
    case Solo = 'solo';

    public function label(): string
    {
        return match ($this) {
            self::Levels => 'Levels',
            self::Timed => 'Timed',
            self::Battle => 'Battle',
            self::Solo => 'Solo',
        };
    }

    /** The line under the picker. */
    public function line(): string
    {
        return match ($this) {
            self::Levels => 'Clear each district for up to three stars.',
            self::Timed => '90 seconds to swallow all you can.',
            self::Battle => 'Outgrow three rival holes, or be swallowed.',
            self::Solo => 'No rush: clear the block as the clock counts up.',
        };
    }

    /** Whether it can be played yet: Battle arrives in version 2. */
    public function playable(): bool
    {
        return $this !== self::Battle;
    }

    /**
     * The modes Home's picker shows, in order: Levels, Timed and Solo.
     *
     * @return list<self>
     */
    public static function picker(): array
    {
        return array_values(array_filter(self::cases(), static fn (self $mode): bool => $mode->playable()));
    }

    /** Whether Play starts a round of it straight from Home; Levels opens its path first. */
    public function quickPlay(): bool
    {
        return $this === self::Timed || $this === self::Solo;
    }
}
