<?php

declare(strict_types=1);

namespace App\Scenes;

/**
 * The body layers of a round and which pairs pass through each other.
 *
 * - Things standing in the city are on `fits-N`, N the smallest tier
 *   that swallows them.
 * - The mouth moves what fits to `falling-N`. That layer ignores the
 *   ground but rests on the hole's apron, so it tips over the rim under
 *   its own weight.
 * - Once anything of it is below ground it is `sunk`, which never goes
 *   back.
 */
final class Layers
{
    public const string Ground = 'ground';

    public const string Hole = 'hole';

    public const string Mouth = 'mouth';

    public const string Sink = 'sink';

    public const string Bottom = 'bottom';

    /** The sensor along the camera's line to the hole (HoleMarks). */
    public const string Sight = 'sight';

    public const string Sunk = 'sunk';

    public static function fits(int $tier): string
    {
        return 'fits-'.$tier;
    }

    public static function falling(int $tier): string
    {
        return 'falling-'.$tier;
    }

    /**
     * @return list<array{0: string, 1: string}>
     */
    public static function passThrough(int $tiers): array
    {
        $pairs = [
            [self::Sunk, self::Ground],
            [self::Hole, self::Ground],
            [self::Mouth, self::Hole],
            [self::Sink, self::Hole],
            [self::Bottom, self::Hole],
            [self::Mouth, self::Sink],
            [self::Mouth, self::Bottom],
            [self::Sink, self::Bottom],
            [self::Sight, self::Ground],
            [self::Sight, self::Hole],
            [self::Sight, self::Mouth],
            [self::Sight, self::Sink],
            [self::Sight, self::Bottom],
        ];
        for ($tier = 1; $tier <= $tiers; $tier++) {
            $pairs[] = [self::falling($tier), self::Ground];
            $pairs[] = [self::Hole, self::fits($tier)];
        }

        return $pairs;
    }
}
