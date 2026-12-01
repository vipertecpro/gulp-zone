<?php

declare(strict_types=1);

namespace App\Game;

/** The graphics setting: game3d's `quality` presets, `auto` letting the engine choose. */
enum Quality: string
{
    case Auto = 'auto';
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
