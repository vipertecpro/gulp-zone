<?php

declare(strict_types=1);

namespace App\Game;

use InvalidArgumentException;

/**
 * How the city's people and traffic are timed (Traffic), from config/gulp.php
 * `life`, with each moving kind's footprint from its model.
 */
final readonly class TrafficRules
{
    /**
     * @param  array<string, array{0: float, 1: float}>  $footprints  by kind value: [width, length], metres
     * @param  float  $repeat  seconds after which the whole city moves the same again: a whole number of clock ticks and signal cycles
     * @param  float  $tick  seconds between the engine's clock ticks, each handing out the next tick's moves
     * @param  float  $margin  metres kept between a mover and another's way where they cross, and before a stop
     * @param  float  $gap  metres between vehicles in a lane, bumper to bumper
     * @param  float  $ease  metres a vehicle slows to a stop over, and pulls away over
     * @param  float  $wait  seconds a mover waits out of sight at least, before it comes in again
     * @param  float  $spacing  seconds at least between walkers coming in on one way
     * @param  float  $leeway  the share a walker's speed may change by to meet its crossings
     * @param  array{walk: float, drive: float}  $turn  seconds a mover turns over at a corner
     */
    public function __construct(
        public array $footprints,
        public float $repeat = 120.0,
        public float $tick = 30.0,
        public float $margin = 0.6,
        public float $gap = 2.5,
        public float $ease = 6.0,
        public float $wait = 1.0,
        public float $spacing = 2.0,
        public float $leeway = 0.2,
        public array $turn = ['walk' => 0.35, 'drive' => 0.6],
    ) {
        if ($tick <= 0.0 || fmod($repeat, $tick) > 1e-6) {
            throw new InvalidArgumentException('The city\'s repeat must be a whole number of clock ticks.');
        }
    }

    /** How many clock ticks the city's repeat holds. */
    public function ticks(): int
    {
        return (int) round($this->repeat / $this->tick);
    }

    /**
     * A kind's footprint: [width, length], metres.
     *
     * @return array{0: float, 1: float}
     */
    public function footprint(PropKind $kind): array
    {
        return $this->footprints[$kind->value] ?? throw new InvalidArgumentException("No footprint for a {$kind->label()}.");
    }
}
