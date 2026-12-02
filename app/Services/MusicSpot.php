<?php

declare(strict_types=1);

namespace App\Services;

/** Where the music is heard, which sets its volume (config `gulp.music.volume`). */
enum MusicSpot: string
{
    /** Splash, Home, Level select, Skins: the full menu volume. */
    case Menu = 'menu';

    /** A round, and Results after it: quieter, under the play. */
    case Round = 'round';
}
