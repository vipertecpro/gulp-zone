<?php

declare(strict_types=1);

namespace App\Game;

/** One thing standing in the city: its id, kind, and where it stands and faces (degrees). */
final readonly class Placement
{
    public function __construct(
        public string $id,
        public PropKind $kind,
        public float $x,
        public float $z,
        public float $yaw,
    ) {}
}
