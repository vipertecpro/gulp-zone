<?php

declare(strict_types=1);

namespace App\Game;

/**
 * A district's flat ground, drawn under everything: dark roads, the paving
 * of paths and round plazas, lawns, and the white dashes down the roads.
 * The scene lays each kind as one model; none of it has a body or can be
 * swallowed (the hole's mouth is cut out of all of it).
 */
final readonly class Ground
{
    /**
     * @param  list<array{0: float, 1: float, 2: float, 3: float}>  $roads  [x, z, width, depth], centred
     * @param  list<array{0: float, 1: float, 2: float, 3: float}>  $paths  as roads
     * @param  list<array{0: float, 1: float, 2: float}>  $plazas  [x, z, radius]
     * @param  list<array{0: float, 1: float, 2: float, 3: float}>  $lawns  as roads
     * @param  list<array{0: float, 1: float, 2: float}>  $lines  [x, z, yaw]: one dash each
     */
    public function __construct(
        public array $roads = [],
        public array $paths = [],
        public array $plazas = [],
        public array $lawns = [],
        public array $lines = [],
    ) {}
}
