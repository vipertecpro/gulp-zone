<?php

declare(strict_types=1);

namespace App\Game;

use InvalidArgumentException;

/**
 * A way through the city: people along a pavement, or cars, vans, scooters
 * and the bus in one lane of a road. Its points [x, z] run from where its
 * movers come in, off the map, to where they leave, off the map again, so
 * no one is seen to start, stop for good or go round in circles.
 *
 * Every mover on it goes at its speed (a walker's may be eased a little to
 * meet its crossings' windows, Traffic), and leaves before it comes in
 * again: at the far end it is taken back to the start out of sight, and
 * waits there for its next time through.
 *
 * Yaw follows game3d: degrees, 0 facing +z, turning toward +x.
 */
final readonly class Route
{
    /**
     * @param  non-empty-list<PropKind>  $movers  what goes through, in the order they first come in
     * @param  list<array{0: float, 1: float}>  $points  from where they come in to where they leave, at least two
     */
    public function __construct(
        public string $id,
        public array $movers,
        public array $points,
        public float $speed,
    ) {
        if (count($points) < 2) {
            throw new InvalidArgumentException("Route {$id} needs at least two points.");
        }
        if ($speed <= 0.0) {
            throw new InvalidArgumentException("Route {$id} needs a speed above 0.");
        }
        $walks = $movers[0]->walks();
        foreach ($movers as $kind) {
            if (! $kind->moves()) {
                throw new InvalidArgumentException("Route {$id}: a {$kind->label()} does not move; only people walk and cars, vans, scooters and the bus drive.");
            }
            if ($kind->walks() !== $walks) {
                throw new InvalidArgumentException("Route {$id}: people and vehicles go their own ways.");
            }
        }
        for ($leg = 0; $leg < count($points) - 1; $leg++) {
            if ($this->leg($leg)['length'] < 0.01) {
                throw new InvalidArgumentException("Route {$id}: points {$leg} and the next are in the same place.");
            }
        }
    }

    /** Whether people walk it (or vehicles drive it). */
    public function walked(): bool
    {
        return $this->movers[0]->walks();
    }

    /** How many legs it has: one fewer than its points. */
    public function legs(): int
    {
        return count($this->points) - 1;
    }

    /** End to end, metres. */
    public function length(): float
    {
        $length = 0.0;
        for ($leg = 0; $leg < $this->legs(); $leg++) {
            $length += $this->leg($leg)['length'];
        }

        return $length;
    }

    /**
     * The leg from point `$leg` to the next.
     *
     * @return array{from: array{0: float, 1: float}, to: array{0: float, 1: float}, length: float, heading: float}
     */
    public function leg(int $leg): array
    {
        $from = $this->points[$leg];
        $to = $this->points[$leg + 1];

        return ['from' => $from, 'to' => $to, 'length' => hypot($to[0] - $from[0], $to[1] - $from[1]), 'heading' => self::heading($from, $to)];
    }

    /** How far along it point `$index` is, metres. */
    public function distanceTo(int $index): float
    {
        $distance = 0.0;
        for ($leg = 0; $leg < $index; $leg++) {
            $distance += $this->leg($leg)['length'];
        }

        return $distance;
    }

    /**
     * The point `$distance` metres along it, held to its ends, and the way
     * its leg there faces.
     *
     * @return array{x: float, z: float, yaw: float, leg: int}
     */
    public function at(float $distance): array
    {
        $distance = max(0.0, $distance);
        for ($index = 0; $index < $this->legs(); $index++) {
            $leg = $this->leg($index);
            if ($distance <= $leg['length'] || $index === $this->legs() - 1) {
                $share = min(1.0, $distance / $leg['length']);

                return [
                    'x' => $leg['from'][0] + ($leg['to'][0] - $leg['from'][0]) * $share,
                    'z' => $leg['from'][1] + ($leg['to'][1] - $leg['from'][1]) * $share,
                    'yaw' => $leg['heading'],
                    'leg' => $index,
                ];
            }
            $distance -= $leg['length'];
        }

        throw new InvalidArgumentException("Route {$this->id} has no legs.");
    }

    /**
     * The signal phase a vehicle on it waits for: 0 for a lane running
     * along z (north and south), 1 along x. Its first leg decides.
     */
    public function phase(): int
    {
        $leg = $this->leg(0);

        return abs($leg['to'][1] - $leg['from'][1]) >= abs($leg['to'][0] - $leg['from'][0]) ? 0 : 1;
    }

    /**
     * The stretches of this route that pass within `$reach` of another,
     * as [from, to] metres along this one, in order and joined where they
     * touch: where its movers might meet that route's.
     *
     * @return list<array{0: float, 1: float}>
     */
    public function near(self $other, float $reach): array
    {
        $stretches = [];
        for ($index = 0; $index < $this->legs(); $index++) {
            $leg = $this->leg($index);
            $start = $this->distanceTo($index);
            for ($otherIndex = 0; $otherIndex < $other->legs(); $otherIndex++) {
                $otherLeg = $other->leg($otherIndex);
                $span = $this->within($leg['from'], $leg['to'], $otherLeg['from'], $otherLeg['to'], $reach);
                if ($span !== null) {
                    $stretches[] = [$start + $span[0] * $leg['length'], $start + $span[1] * $leg['length']];
                }
            }
        }

        return self::joined($stretches, 0.0);
    }

    /**
     * Stretches [from, to] put in order, any that overlap or come within
     * `$apart` of each other made one.
     *
     * @param  list<array{0: float, 1: float}>  $stretches
     * @return list<array{0: float, 1: float}>
     */
    public static function joined(array $stretches, float $apart): array
    {
        usort($stretches, fn (array $a, array $b): int => $a[0] <=> $b[0]);
        $joined = [];
        foreach ($stretches as [$from, $to]) {
            $last = array_key_last($joined);
            if ($last !== null && $from <= $joined[$last][1] + $apart) {
                $joined[$last] = [$joined[$last][0], max($joined[$last][1], $to)];

                continue;
            }
            $joined[] = [$from, $to];
        }

        return $joined;
    }

    /**
     * The heading from one point to another, degrees.
     *
     * @param  array{0: float, 1: float}  $from
     * @param  array{0: float, 1: float}  $to
     */
    public static function heading(array $from, array $to): float
    {
        return rad2deg(atan2($to[0] - $from[0], $to[1] - $from[1]));
    }

    /** An angle as the engine keeps a yaw: from -180 to 180 degrees. */
    public static function wrap(float $degrees): float
    {
        return $degrees - 360.0 * round($degrees / 360.0);
    }

    /**
     * The share of segment a (0 at its start, 1 at its end) that lies within
     * `$reach` of segment b, or null when none does. The distance from a
     * point moving along a to b is convex, so that share is one stretch:
     * found from its nearest point outward by halving.
     *
     * @param  array{0: float, 1: float}  $a0
     * @param  array{0: float, 1: float}  $a1
     * @param  array{0: float, 1: float}  $b0
     * @param  array{0: float, 1: float}  $b1
     * @return array{0: float, 1: float}|null
     */
    private function within(array $a0, array $a1, array $b0, array $b1, float $reach): ?array
    {
        $gap = fn (float $u): float => self::toSegment([$a0[0] + ($a1[0] - $a0[0]) * $u, $a0[1] + ($a1[1] - $a0[1]) * $u], $b0, $b1);
        // The nearest point: a convex distance has one low, which thirds close in on.
        [$low, $high] = [0.0, 1.0];
        for ($step = 0; $step < 60; $step++) {
            $first = $low + ($high - $low) / 3;
            $second = $high - ($high - $low) / 3;
            if ($gap($first) <= $gap($second)) {
                $high = $second;
            } else {
                $low = $first;
            }
        }
        $nearest = ($low + $high) / 2;
        if ($gap($nearest) >= $reach) {
            return null;
        }
        $edge = function (float $inside, float $outside) use ($gap, $reach): float {
            if ($gap($outside) < $reach) {
                return $outside;
            }
            for ($step = 0; $step < 40; $step++) {
                $middle = ($inside + $outside) / 2;
                if ($gap($middle) < $reach) {
                    $inside = $middle;
                } else {
                    $outside = $middle;
                }
            }

            return $inside;
        };

        return [$edge($nearest, 0.0), $edge($nearest, 1.0)];
    }

    /**
     * How far a point is from a segment, metres.
     *
     * @param  array{0: float, 1: float}  $point
     * @param  array{0: float, 1: float}  $from
     * @param  array{0: float, 1: float}  $to
     */
    public static function toSegment(array $point, array $from, array $to): float
    {
        $dx = $to[0] - $from[0];
        $dz = $to[1] - $from[1];
        $squared = $dx * $dx + $dz * $dz;
        $share = $squared > 0.0 ? max(0.0, min(1.0, (($point[0] - $from[0]) * $dx + ($point[1] - $from[1]) * $dz) / $squared)) : 0.0;

        return hypot($point[0] - $from[0] - $dx * $share, $point[1] - $from[1] - $dz * $share);
    }
}
