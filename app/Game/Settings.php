<?php

declare(strict_types=1);

namespace App\Game;

/** The player's switches: sound, music and haptics each on or off, and the graphics quality. */
final readonly class Settings
{
    public function __construct(
        public bool $sound = true,
        public bool $music = true,
        public bool $haptics = true,
        public Quality $quality = Quality::Auto,
    ) {}

    /** These settings with one switch (`sound`, `music` or `haptics`) turned over; anything else changes nothing. */
    public function flipped(string $switch): self
    {
        return new self(
            $switch === 'sound' ? ! $this->sound : $this->sound,
            $switch === 'music' ? ! $this->music : $this->music,
            $switch === 'haptics' ? ! $this->haptics : $this->haptics,
            $this->quality,
        );
    }
}
