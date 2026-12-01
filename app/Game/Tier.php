<?php

declare(strict_types=1);

namespace App\Game;

/**
 * One size the hole can be: how wide it is, when it gets there, how far
 * the camera pulls back and how fast it moves.
 */
final readonly class Tier
{
    public function __construct(
        public int $number,
        public float $radius,
        public int $growsAt,
        public float $cameraDistance,
        public float $speed,
    ) {}
}
