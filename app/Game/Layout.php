<?php

declare(strict_types=1);

namespace App\Game;

use InvalidArgumentException;

/**
 * The shapes a level file lays things out in, so a district reads as what
 * it is (a ring of trees round the fountain, a row of bollards along the
 * kerb) rather than a list of numbers: a line, a ring and a grid, each
 * giving points [x, z, yaw] in a fixed order. Positions are rounded to the
 * centimetre and yaws to the degree, so the same file always lays out the
 * same city.
 *
 * Yaw follows game3d: degrees, 0 facing +z, turning towards +x.
 */
final class Layout
{
    /**
     * `$count` points evenly from `$from` to `$to`, both ends included (one
     * point sits at `$from`), all facing `$yaw`.
     *
     * @param  array{0: float, 1: float}  $from
     * @param  array{0: float, 1: float}  $to
     * @return list<array{0: float, 1: float, 2: float}>
     */
    public static function line(array $from, array $to, int $count, float $yaw = 0.0): array
    {
        self::atLeastOne($count, 'line');
        $points = [];
        for ($index = 0; $index < $count; $index++) {
            $share = $count === 1 ? 0.0 : $index / ($count - 1);
            $points[] = self::point($from[0] + ($to[0] - $from[0]) * $share, $from[1] + ($to[1] - $from[1]) * $share, $yaw);
        }

        return $points;
    }

    /**
     * `$count` points evenly round a circle, the first at `$start` degrees
     * (0 on +x, 90 on +z), each facing the middle (`in`), away from it
     * (`out`) or a fixed yaw.
     *
     * @param  array{0: float, 1: float}  $center
     * @return list<array{0: float, 1: float, 2: float}>
     */
    public static function ring(array $center, float $radius, int $count, float $start = 0.0, string|float $face = 0.0): array
    {
        self::atLeastOne($count, 'ring');
        $points = [];
        for ($index = 0; $index < $count; $index++) {
            $angle = deg2rad($start + 360.0 * $index / $count);
            $yaw = match ($face) {
                'in' => rad2deg(atan2(-cos($angle), -sin($angle))),
                'out' => rad2deg(atan2(cos($angle), sin($angle))),
                default => is_float($face) ? $face : throw new InvalidArgumentException("A ring faces 'in', 'out' or a yaw, not '{$face}'."),
            };
            $points[] = self::point($center[0] + $radius * cos($angle), $center[1] + $radius * sin($angle), $yaw);
        }

        return $points;
    }

    /**
     * `$columns` by `$rows` points centred on `$center`, `$gap` apart in x
     * and z, row by row from the lowest z, all facing `$yaw`.
     *
     * @param  array{0: float, 1: float}  $center
     * @param  array{0: float, 1: float}  $gap
     * @return list<array{0: float, 1: float, 2: float}>
     */
    public static function grid(array $center, int $columns, int $rows, array $gap, float $yaw = 0.0): array
    {
        self::atLeastOne($columns * $rows, 'grid');
        $points = [];
        for ($row = 0; $row < $rows; $row++) {
            for ($column = 0; $column < $columns; $column++) {
                $points[] = self::point(
                    $center[0] + ($column - ($columns - 1) / 2) * $gap[0],
                    $center[1] + ($row - ($rows - 1) / 2) * $gap[1],
                    $yaw,
                );
            }
        }

        return $points;
    }

    /**
     * A route's corners there and back along a road: out from `$from` to
     * `$to` in the lane on the left (traffic keeps left), round the far end
     * in a half circle of `$bends` straight pieces, back in the other lane and
     * round the near end the same way. The lanes' middles are `$apart` metres
     * apart, either side of the line. Left is +x for something facing +z, as
     * game3d turns (a yaw toward +x turns left).
     *
     * @param  array{0: float, 1: float}  $from
     * @param  array{0: float, 1: float}  $to
     * @return list<array{0: float, 1: float}>
     */
    public static function shuttle(array $from, array $to, float $apart, int $bends): array
    {
        self::atLeastOne($bends, 'shuttle\'s bend');
        $length = hypot($to[0] - $from[0], $to[1] - $from[1]);
        if ($length <= 0.0 || $apart <= 0.0) {
            throw new InvalidArgumentException('A shuttle needs two different ends and lanes apart.');
        }
        $ahead = [($to[0] - $from[0]) / $length, ($to[1] - $from[1]) / $length];
        $left = [$ahead[1], -$ahead[0]];
        $half = $apart / 2;
        $corners = [];
        foreach ([[$from, $to, 1.0], [$to, $from, -1.0]] as [$start, $end, $way]) {
            // Along one lane, then round the end it reaches: from its lane's side, past the end, to the other side.
            $corners[] = self::corner($start[0] + $left[0] * $half * $way, $start[1] + $left[1] * $half * $way);
            for ($bend = 0; $bend < $bends; $bend++) {
                $angle = M_PI * $bend / $bends;
                $corners[] = self::corner(
                    $end[0] + $half * $way * (cos($angle) * $left[0] + sin($angle) * $ahead[0]),
                    $end[1] + $half * $way * (cos($angle) * $left[1] + sin($angle) * $ahead[1]),
                );
            }
        }

        return $corners;
    }

    /** @return array{0: float, 1: float} */
    private static function corner(float $x, float $z): array
    {
        return [round($x, 2) + 0.0, round($z, 2) + 0.0];
    }

    /** @return array{0: float, 1: float, 2: float} */
    private static function point(float $x, float $z, float $yaw): array
    {
        $yaw = fmod(round($yaw) + 360.0, 360.0);

        return [round($x, 2) + 0.0, round($z, 2) + 0.0, $yaw];
    }

    private static function atLeastOne(int $count, string $shape): void
    {
        if ($count < 1) {
            throw new InvalidArgumentException("A {$shape} needs at least one point.");
        }
    }
}
