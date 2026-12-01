<?php

declare(strict_types=1);

namespace App\Game;

/**
 * One thing in the city: its id, kind, where it stands and faces (degrees),
 * and how far it is tipped over (degrees; 90 lies it on its side, its foot
 * at x, z and its top toward its yaw), as a knocked-over lamp is. A person
 * or a vehicle on a `route` starts here and goes round that route's loop.
 */
final readonly class Placement
{
    public function __construct(
        public string $id,
        public PropKind $kind,
        public float $x,
        public float $z,
        public float $yaw,
        public float $tilt = 0.0,
        public ?string $route = null,
    ) {}
}
