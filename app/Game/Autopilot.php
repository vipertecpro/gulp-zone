<?php

declare(strict_types=1);

namespace App\Game;

/**
 * Picks where a hole that plays itself goes next: the nearest thing still
 * standing that it can swallow at its size. The demo round uses it now;
 * the home screen's attract mode and the Battle rivals will too.
 */
final readonly class Autopilot
{
    public function __construct(private Level $level) {}

    /**
     * The nearest thing that fits a hole of `$tier` at x, z, leaving out
     * the ids in `$skip` (eaten, or given up on); null when none is left.
     *
     * @param  array<string, bool>  $skip
     */
    public function next(Tier $tier, float $x, float $z, array $skip): ?Placement
    {
        $best = null;
        $nearest = INF;
        foreach ($this->level->placements as $placement) {
            if (isset($skip[$placement->id]) || ! $this->level->ladder->fits($this->level->type($placement->kind)->size, $tier)) {
                continue;
            }
            $distance = hypot($placement->x - $x, $placement->z - $z);
            if ($distance < $nearest) {
                $nearest = $distance;
                $best = $placement;
            }
        }

        return $best;
    }
}
