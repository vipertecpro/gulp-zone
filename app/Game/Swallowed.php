<?php

declare(strict_types=1);

namespace App\Game;

/** What one swallow did: the round after it, the points it scored and at what multiplier. */
final readonly class Swallowed
{
    public function __construct(public Round $round, public int $gained, public int $multiplier) {}
}
