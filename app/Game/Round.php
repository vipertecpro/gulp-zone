<?php

declare(strict_types=1);

namespace App\Game;

/**
 * One round's tally: base points (which grow the hole), the score (base
 * points times the combo), the combo, and how many of each kind went down.
 */
final readonly class Round
{
    /**
     * @param  array<string, int>  $eaten  by kind value
     */
    public function __construct(
        public Combo $combo,
        public int $basePoints = 0,
        public int $score = 0,
        public array $eaten = [],
    ) {}

    public function swallow(PropType $type, float $time): Swallowed
    {
        $combo = $this->combo->swallowAt($time);
        $gained = $type->points * $combo->multiplier;
        $eaten = $this->eaten;
        $eaten[$type->kind->value] = ($eaten[$type->kind->value] ?? 0) + 1;

        return new Swallowed(
            new self($combo, $this->basePoints + $type->points, $this->score + $gained, $eaten),
            $gained,
            $combo->multiplier,
        );
    }

    public function ate(PropKind $kind): bool
    {
        return ($this->eaten[$kind->value] ?? 0) > 0;
    }
}
