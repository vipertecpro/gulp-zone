<?php

declare(strict_types=1);

namespace App\Game;

use InvalidArgumentException;

/**
 * A loop the city's movers go round for ever: people on a pavement, cars,
 * vans and the bus in a road's lanes. Its corners are points [x, z] in
 * order, the last leading back to the first; its movers set off evenly
 * spaced round it, all at its speed, so they never close on one another.
 *
 * Every mover heads straight for its next corner, and as it comes within
 * `$reach` of it turns for the one after: the engine does this with a
 * sensor at each corner (CityLife), so the path drawn is the loop with each
 * corner cut a little. `corners()` works out what each corner tells a
 * mover, and `path()` the line it then follows, for the tests that keep it
 * clear of everything standing.
 *
 * Yaw follows game3d: degrees, 0 facing +z, turning toward +x.
 */
final readonly class Route
{
    /** How often the cut corners are worked out round the loop before they settle (each pass takes the last one's way in). */
    private const int Passes = 3;

    /**
     * @param  non-empty-list<PropKind>  $movers  what goes round, in order round the loop from its first corner
     * @param  list<array{0: float, 1: float}>  $points  its corners, at least two (two: there and back along one line)
     */
    public function __construct(
        public string $id,
        public array $movers,
        public array $points,
        public float $speed,
    ) {
        if (count($points) < 2) {
            throw new InvalidArgumentException("Route {$id} needs at least two corners.");
        }
        if ($speed <= 0.0) {
            throw new InvalidArgumentException("Route {$id} needs a speed above 0.");
        }
        $walks = $movers[0]->walks();
        foreach ($movers as $kind) {
            if (! $kind->moves()) {
                throw new InvalidArgumentException("Route {$id}: a {$kind->label()} does not move; only people walk and cars, vans and the bus drive.");
            }
            if ($kind->walks() !== $walks) {
                throw new InvalidArgumentException("Route {$id}: people and vehicles go round loops of their own.");
            }
        }
        foreach (array_keys($points) as $leg) {
            if ($this->leg($leg)['length'] < 0.01) {
                throw new InvalidArgumentException("Route {$id}: corners {$leg} and the next are in the same place.");
            }
        }
    }

    /** Whether people walk it (or vehicles drive it). */
    public function walked(): bool
    {
        return $this->movers[0]->walks();
    }

    /** Once round, metres. */
    public function length(): float
    {
        $length = 0.0;
        foreach (array_keys($this->points) as $leg) {
            $length += $this->leg($leg)['length'];
        }

        return $length;
    }

    /**
     * The leg from corner `$leg` to the next.
     *
     * @return array{from: array{0: float, 1: float}, to: array{0: float, 1: float}, length: float, heading: float}
     */
    public function leg(int $leg): array
    {
        $from = $this->points[$leg % count($this->points)];
        $to = $this->points[($leg + 1) % count($this->points)];

        return ['from' => $from, 'to' => $to, 'length' => hypot($to[0] - $from[0], $to[1] - $from[1]), 'heading' => self::heading($from, $to)];
    }

    /**
     * Where the `$index`th mover starts: `$index` shares of the loop on from
     * its first corner, facing along its leg.
     *
     * @return array{x: float, z: float, yaw: float, leg: int}
     */
    public function start(int $index): array
    {
        return $this->at($this->length() * $index / count($this->movers));
    }

    /**
     * The point `$distance` metres round the loop from its first corner.
     *
     * @return array{x: float, z: float, yaw: float, leg: int}
     */
    public function at(float $distance): array
    {
        $distance = fmod($distance, $this->length());
        foreach (array_keys($this->points) as $index) {
            $leg = $this->leg($index);
            if ($distance < $leg['length'] || $index === count($this->points) - 1) {
                $share = min(1.0, $distance / $leg['length']);

                return [
                    'x' => round($leg['from'][0] + ($leg['to'][0] - $leg['from'][0]) * $share, 3),
                    'z' => round($leg['from'][1] + ($leg['to'][1] - $leg['from'][1]) * $share, 3),
                    'yaw' => round($this->compass($leg['heading']), 2),
                    'leg' => $index,
                ];
            }
            $distance -= $leg['length'];
        }

        throw new InvalidArgumentException("Route {$this->id} has no corners.");
    }

    /**
     * What each corner tells a mover that comes within `$reach` of it: head
     * straight for the next corner (`to`), taking `seconds` at the route's
     * speed from where it turned, and turn to face it (`yaw`, from the way it
     * came in, the short way round) over `turn` seconds, `$turn` at most and
     * less on a short leg, so each turn ends before the next corner.
     *
     * @return list<array{at: array{0: float, 1: float}, to: array{0: float, 1: float}, seconds: float, yaw: float, turn: float}>
     */
    public function corners(float $reach, float $turn): array
    {
        $path = $this->path($reach);
        $count = count($this->points);
        $corners = [];
        foreach ($this->points as $index => $at) {
            $from = $path[$index];
            $to = $this->points[($index + 1) % $count];
            $in = self::heading($path[($index + $count - 1) % $count], $at);
            $seconds = hypot($to[0] - $from[0], $to[1] - $from[1]) / $this->speed;
            $corners[] = [
                'at' => $at,
                'to' => $to,
                'seconds' => round($seconds, 3),
                'yaw' => round(self::wrap($in) + self::wrap(self::heading($from, $to) - $in), 2),
                'turn' => round(min($turn, $seconds * 0.8), 3),
            ];
        }

        return $corners;
    }

    /**
     * The line a mover follows once round: from each corner's turning point
     * (`$reach` before the corner, on its way in) straight to the next one's.
     *
     * @return list<array{0: float, 1: float}>
     */
    public function path(float $reach): array
    {
        $count = count($this->points);
        $turns = $this->points;
        for ($pass = 0; $pass < self::Passes; $pass++) {
            foreach ($this->points as $index => $at) {
                $from = $turns[($index + $count - 1) % $count];
                $length = hypot($at[0] - $from[0], $at[1] - $from[1]);
                $share = $length > $reach ? $reach / $length : 0.0;
                $turns[$index] = [$at[0] - ($at[0] - $from[0]) * $share, $at[1] - ($at[1] - $from[1]) * $share];
            }
        }

        return array_map(fn (array $point): array => [round($point[0], 3), round($point[1], 3)], $turns);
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

    /** An angle from 0 to 360 degrees, as a level file writes a yaw. */
    private function compass(float $degrees): float
    {
        return fmod(fmod($degrees, 360.0) + 360.0, 360.0);
    }
}
