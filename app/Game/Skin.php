<?php

declare(strict_types=1);

namespace App\Game;

/**
 * The hole skins, by the ids config/gulp.php `skins` and `progression.unlocks`
 * use. Each has a name and the two colours its reveal card is drawn in (the
 * rim and the opening); the 3D rims arrive with the Skins screen.
 */
enum Skin: string
{
    case VioletRim = 'violet-rim';
    case MonsterMouth = 'monster-mouth';
    case AlienMaw = 'alien-maw';
    case StarVortex = 'star-vortex';

    public function label(): string
    {
        return match ($this) {
            self::VioletRim => 'Violet Rim',
            self::MonsterMouth => 'Monster Mouth',
            self::AlienMaw => 'Alien Maw',
            self::StarVortex => 'Star Vortex',
        };
    }

    /** The rim's colour on the reveal card. */
    public function rim(): string
    {
        return match ($this) {
            self::VioletRim => '#8f7bff',
            self::MonsterMouth => '#e0566f',
            self::AlienMaw => '#6dff8a',
            self::StarVortex => '#ffb347',
        };
    }

    /** The opening's colour inside the rim. */
    public function inner(): string
    {
        return match ($this) {
            self::VioletRim => '#0b0e26',
            self::MonsterMouth => '#3a0b18',
            self::AlienMaw => '#062614',
            self::StarVortex => '#1a1150',
        };
    }
}
