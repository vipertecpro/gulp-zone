<?php

declare(strict_types=1);

namespace App\Game;

/**
 * The hole skins, by the ids config/gulp.php `skins` and `progression.unlocks`
 * use: the catalog in code. Each has a name, a rarity, a picture for the
 * Skins screen and the reveal card (public/img/skins, drawn by
 * art/ui-art.swift), and the look it gives the hole in the world
 * (HoleRig::wear()): the rim ring's colour, the tint of the funnel's
 * gradient, the shaft's colour, and how the rim's glow pulses.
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

    public function rarity(): Rarity
    {
        return match ($this) {
            self::VioletRim => Rarity::Common,
            self::MonsterMouth, self::AlienMaw => Rarity::Rare,
            self::StarVortex => Rarity::Legendary,
        };
    }

    /** Its picture, a path under public/ as an image's `src` takes it. */
    public function picture(): string
    {
        return 'img/skins/'.$this->value.'.webp';
    }

    /** The rim ring's colour, and its glow's. */
    public function rim(): string
    {
        return match ($this) {
            self::VioletRim => '#8f7bff',
            self::MonsterMouth => '#e0566f',
            self::AlienMaw => '#6dff8a',
            self::StarVortex => '#ffb347',
        };
    }

    /**
     * The funnel's tint: the funnel model's vertex colours are a grey
     * gradient from the lip to the throat, and this colours it.
     */
    public function funnel(): string
    {
        return match ($this) {
            self::VioletRim => '#755fff',
            self::MonsterMouth => '#ff5a78',
            self::AlienMaw => '#3cff78',
            self::StarVortex => '#5b6bff',
        };
    }

    /**
     * How the rim's glow pulses (game3d `material` envelope): `pulse` times a
     * second, down to `low` of its strength. A slow breath for Violet Rim, a
     * hungry throb for Monster Mouth.
     *
     * @return array{pulse: float, low: float}
     */
    public function glow(): array
    {
        return match ($this) {
            self::VioletRim => ['pulse' => 0.5, 'low' => 0.5],
            self::MonsterMouth => ['pulse' => 1.4, 'low' => 0.2],
            self::AlienMaw => ['pulse' => 0.9, 'low' => 0.1],
            self::StarVortex => ['pulse' => 2.2, 'low' => 0.4],
        };
    }

    /** The shaft's colour under the funnel, and the opening's on a card. */
    public function inner(): string
    {
        return match ($this) {
            self::VioletRim => '#140c34',
            self::MonsterMouth => '#2a0612',
            self::AlienMaw => '#03200e',
            self::StarVortex => '#120c44',
        };
    }
}
