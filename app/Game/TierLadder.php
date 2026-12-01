<?php

declare(strict_types=1);

namespace App\Game;

use InvalidArgumentException;

/**
 * The hole's sizes from smallest to largest, and the one rule that decides
 * what it can swallow: a thing fits when its footprint is at most
 * `fitRatio` of the hole's radius.
 */
final readonly class TierLadder
{
    /**
     * @param  non-empty-list<Tier>  $tiers  smallest first, the first growing at 0 points
     */
    public function __construct(public array $tiers, public float $fitRatio)
    {
        if ($tiers[0]->growsAt !== 0) {
            throw new InvalidArgumentException('The first tier must start at 0 points.');
        }
        foreach ($tiers as $index => $tier) {
            $before = $tiers[$index - 1] ?? null;
            if ($tier->number !== $index + 1) {
                throw new InvalidArgumentException("Tier {$tier->number} is out of order.");
            }
            if ($before !== null && ($tier->radius <= $before->radius || $tier->growsAt <= $before->growsAt)) {
                throw new InvalidArgumentException("Tier {$tier->number} must be wider and later than tier {$before->number}.");
            }
        }
        if ($fitRatio <= 0.0 || $fitRatio > 1.0) {
            throw new InvalidArgumentException('The fit ratio must be above 0 and at most 1.');
        }
    }

    public function first(): Tier
    {
        return $this->tiers[0];
    }

    public function last(): Tier
    {
        return $this->tiers[count($this->tiers) - 1];
    }

    /** The tier a hole is at once it has swallowed `$basePoints`. */
    public function at(int $basePoints): Tier
    {
        $reached = $this->tiers[0];
        foreach ($this->tiers as $tier) {
            if ($basePoints >= $tier->growsAt) {
                $reached = $tier;
            }
        }

        return $reached;
    }

    public function next(Tier $tier): ?Tier
    {
        return $this->tiers[$tier->number] ?? null;
    }

    public function fits(float $size, Tier $tier): bool
    {
        return $size <= $this->fitRatio * $tier->radius + 1e-9;
    }

    /** The smallest tier that swallows a thing of `$size`, or null when none does. */
    public function smallestFitting(float $size): ?Tier
    {
        foreach ($this->tiers as $tier) {
            if ($this->fits($size, $tier)) {
                return $tier;
            }
        }

        return null;
    }

    /** How far from this tier to the next the hole has come, 0 to 1 (1 at the last tier). */
    public function progress(int $basePoints): float
    {
        $tier = $this->at($basePoints);
        $next = $this->next($tier);
        if (! $next instanceof Tier) {
            return 1.0;
        }

        return min(1.0, max(0.0, ($basePoints - $tier->growsAt) / ($next->growsAt - $tier->growsAt)));
    }
}
