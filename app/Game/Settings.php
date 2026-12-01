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
}
