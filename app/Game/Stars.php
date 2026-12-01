<?php

declare(strict_types=1);

namespace App\Game;

/**
 * Stars for a round: one for eating a share of the city, two for a larger
 * share, three for that and its landmark (Sunset Square's clock tower).
 */
final readonly class Stars
{
    public static function earned(Level $level, Round $round): int
    {
        $share = $round->basePoints / max(1, $level->totalBasePoints());
        if ($share >= $level->twoStarShare) {
            return $round->ate($level->thirdStarKind) ? 3 : 2;
        }

        return $share >= $level->oneStarShare ? 1 : 0;
    }
}
