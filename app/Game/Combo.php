<?php

declare(strict_types=1);

namespace App\Game;

/**
 * Swallow again within the window and the multiplier rises by one, up to
 * the cap; wait longer and it is back to ×1.
 */
final readonly class Combo
{
    public function __construct(
        public float $window,
        public int $cap,
        public int $multiplier = 1,
        public ?float $lastAt = null,
    ) {}

    /** The combo after a swallow at `$time` seconds into the round. */
    public function swallowAt(float $time): self
    {
        $continues = $this->lastAt !== null && $time - $this->lastAt <= $this->window;

        return new self($this->window, $this->cap, $continues ? min($this->cap, $this->multiplier + 1) : 1, $time);
    }

    /** The multiplier on show at `$time`: back to 1 once the window has passed. */
    public function at(float $time): int
    {
        return $this->lastAt !== null && $time - $this->lastAt <= $this->window ? $this->multiplier : 1;
    }
}
