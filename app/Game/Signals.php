<?php

declare(strict_types=1);

namespace App\Game;

use InvalidArgumentException;

/**
 * The city's fixed-time signals: one cycle, two phases. Lanes running
 * along z (north and south) have phase 0 green for the first half of the
 * cycle, lanes along x phase 1 for the second; each green ends `clear`
 * seconds early, so the junction empties before the other way goes.
 * People cross a road while its lanes wait: during the other phase's green.
 *
 * Each crossing place keeps the offset of the nearest `wave` point (none:
 * 0), so a car let through one junction can find the next one green.
 */
final readonly class Signals
{
    /**
     * @param  list<array{0: float, 1: float, 2: float}>  $waves  [x, z, offset seconds]
     */
    public function __construct(
        public float $cycle = 30.0,
        public float $clear = 3.0,
        public array $waves = [],
    ) {
        if ($cycle <= 0.0 || $clear < 0.0 || $clear >= $cycle / 2) {
            throw new InvalidArgumentException('signals need a cycle above 0 and a clearance under half of it.');
        }
    }

    /** The offset of the crossing place nearest [x, z], seconds. */
    public function offsetAt(float $x, float $z): float
    {
        $offset = 0.0;
        $nearest = INF;
        foreach ($this->waves as [$waveX, $waveZ, $waveOffset]) {
            $distance = hypot($waveX - $x, $waveZ - $z);
            if ($distance < $nearest) {
                $nearest = $distance;
                $offset = $waveOffset;
            }
        }

        return $offset;
    }

    /** How long one green lasts, seconds. */
    public function green(): float
    {
        return $this->cycle / 2 - $this->clear;
    }

    /**
     * The earliest time from `$at` at which a mover may take `$seconds` to
     * cross a place on `$phase`'s green (offset `$offset`), all of it inside
     * one green; null when the green is too short for it.
     */
    public function nextGo(int $phase, float $offset, float $at, float $seconds): ?float
    {
        if ($seconds > $this->green() + 1e-9) {
            return null;
        }
        $start = $offset + $phase * $this->cycle / 2;
        // The green that began last, at or before `$at`.
        $began = $start + floor(($at - $start) / $this->cycle) * $this->cycle;
        if ($at + $seconds <= $began + $this->green() + 1e-9) {
            return $at;
        }

        return $began + $this->cycle;
    }

    /** Whether a mover may take `$seconds` from `$at` to cross a place on `$phase`'s green. */
    public function allows(int $phase, float $offset, float $at, float $seconds): bool
    {
        $go = $this->nextGo($phase, $offset, $at, $seconds);

        return $go !== null && abs($go - $at) < 1e-9;
    }
}
