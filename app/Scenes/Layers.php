<?php

declare(strict_types=1);

namespace App\Scenes;

/**
 * The body layers of a round and which pairs pass through each other.
 *
 * - Things standing in the city are on `fits-N`, N the smallest tier
 *   that swallows them.
 * - People walking and traffic driving (CityLife) are on `walking-N` and
 *   `driving-N`: kinematic bodies following their carriers, which the
 *   mouth turns dynamic as it takes them.
 * - The mouth moves what fits to `falling-N`. That layer ignores the
 *   ground but rests on the hole's apron, so it tips over the rim under
 *   its own weight.
 * - Once anything of it is below ground it is `sunk`, which never goes
 *   back.
 * - The city's clock (`clock`) and the sensors at its tracks' ends
 *   (`tick`) see only each other.
 * - A scooter's rider (`rider`) is noticed only by the shaft's bottom,
 *   which takes it away once its scooter has gone down the hole.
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

    /** The city's clock, a speck far under the ground (CityLife). */
    public const string Clock = 'clock';

    /** The sensor at the end of each of the clock's tracks (CityLife). */
    public const string Tick = 'tick';

    /** A scooter's rider (CityLife): a sensor that only the shaft's bottom notices, to take it away. */
    public const string Rider = 'rider';

    public static function fits(int $tier): string
    {
        return 'fits-'.$tier;
    }

    public static function falling(int $tier): string
    {
        return 'falling-'.$tier;
    }

    public static function walking(int $tier): string
    {
        return 'walking-'.$tier;
    }

    public static function driving(int $tier): string
    {
        return 'driving-'.$tier;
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
        // The clock and its ticks meet only each other.
        $apart = [self::Ground, self::Hole, self::Mouth, self::Sink, self::Bottom, self::Sight, self::Sunk];
        for ($tier = 1; $tier <= $tiers; $tier++) {
            $pairs[] = [self::falling($tier), self::Ground];
            $pairs[] = [self::Hole, self::fits($tier)];
            $pairs[] = [self::Hole, self::walking($tier)];
            $pairs[] = [self::Hole, self::driving($tier)];
            $apart[] = self::fits($tier);
            $apart[] = self::falling($tier);
            $apart[] = self::walking($tier);
            $apart[] = self::driving($tier);
        }
        foreach ([self::Clock, self::Tick] as $life) {
            foreach ($apart as $layer) {
                $pairs[] = [$life, $layer];
            }
        }
        foreach ([...array_diff($apart, [self::Bottom]), self::Clock, self::Tick] as $layer) {
            $pairs[] = [self::Rider, $layer];
        }

        return $pairs;
    }
}
