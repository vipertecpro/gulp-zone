<?php

declare(strict_types=1);

namespace App\Game;

/**
 * One level on the Levels path as the player stands: its number (from 1),
 * its level id, the best stars won on it, its state, and whether it is the
 * one to play next (the first open level not yet cleared).
 */
final readonly class PathNode
{
    public function __construct(
        public int $number,
        public string $level,
        public int $stars,
        public NodeState $state,
        public bool $current,
    ) {}

    public function playable(): bool
    {
        return $this->state !== NodeState::Locked;
    }
}
