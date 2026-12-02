<?php

declare(strict_types=1);

namespace App\Game;

/**
 * A mover turning to face its way: to `yaw` degrees (game3d's, the short
 * way round from the way it faced) over `duration` seconds from `start`,
 * eased in and out. A turn that takes no time sets its facing as it comes
 * in again.
 */
final readonly class Turn
{
    public function __construct(
        public float $start,
        public float $duration,
        public float $yaw,
    ) {}
}
