<?php

declare(strict_types=1);

namespace App\Game;

/** What every thing of one kind is worth and how big it is (its footprint, in metres). */
final readonly class PropType
{
    public function __construct(
        public PropKind $kind,
        public float $size,
        public int $points,
        public int $tier,
    ) {}
}
