<?php

declare(strict_types=1);

namespace App\Game;

/**
 * Everything one mover does over the city's repeat (Traffic): its moves
 * and jumps, and its turns, each from a time in [0, repeat) and the whole
 * starting over at `repeat`. A move may run on past the repeat's end, into
 * the start of the next. Between moves it stands where the last one left
 * it: at a stop, or out of sight where it comes in.
 */
final readonly class Timeline
{
    /** Seconds within which two moves count as ending together (their times are rounded apart). */
    private const float Together = 0.001;

    /**
     * @param  list<Motion>  $motions  by start
     * @param  list<Turn>  $turns  by start
     * @param  float  $speed  its speed along its route, m/s (a walker's clip keeps pace with it)
     */
    public function __construct(
        public string $mover,
        public string $route,
        public float $repeat,
        public array $motions,
        public array $turns,
        public float $speed,
    ) {}

    /**
     * Where it is at `$time`, which way it faces, and whether it is out of
     * sight (waiting under the ground to come in again).
     *
     * @return array{x: float, z: float, yaw: float, hidden: bool}
     */
    public function at(float $time): array
    {
        $time = fmod(fmod($time, $this->repeat) + $this->repeat, $this->repeat);
        $current = null;
        $since = INF;
        foreach ($this->motions as $motion) {
            $elapsed = fmod($time - $motion->start + $this->repeat, $this->repeat);
            if ($elapsed < $motion->duration) {
                [$x, $z] = $motion->at($elapsed);

                return ['x' => $x, 'z' => $z, 'yaw' => $this->yaw($time), 'hidden' => false];
            }
            // The move that ended last, the repeat wrapping round; of two that ended together, the jump
            // (the one made right at the end of a drive).
            $after = $elapsed - $motion->duration;
            if ($after < $since - self::Together || ($after <= $since + self::Together && $motion->jumps())) {
                $since = $after;
                $current = $motion;
            }
        }
        if ($current === null) {
            return ['x' => 0.0, 'z' => 0.0, 'yaw' => $this->yaw($time), 'hidden' => true];
        }

        return ['x' => $current->to[0], 'z' => $current->to[1], 'yaw' => $this->yaw($time), 'hidden' => $current->hidden];
    }

    /** The way it faces at `$time` (in [0, repeat)), degrees, as its turns ease it. */
    public function yaw(float $time): float
    {
        $count = count($this->turns);
        if ($count === 0) {
            return 0.0;
        }
        $last = 0;
        $since = INF;
        foreach ($this->turns as $index => $turn) {
            $elapsed = fmod($time - $turn->start + $this->repeat, $this->repeat);
            if ($elapsed < $turn->duration) {
                $before = $this->turns[($index + $count - 1) % $count]->yaw;

                return $before + ($turn->yaw - $before) * Motion::eased('inOut', $elapsed / $turn->duration);
            }
            $after = $elapsed - $turn->duration;
            if ($after < $since - self::Together || ($after <= $since + self::Together && $turn->duration <= 0.0)) {
                $since = $after;
                $last = $index;
            }
        }

        return $this->turns[$last]->yaw;
    }
}
