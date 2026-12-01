<?php

declare(strict_types=1);

namespace App\Game;

use InvalidArgumentException;

/**
 * Levels mode's path: the level ids in order (config/gulp.php `campaign`),
 * and the one rule that opens them. The first is always open; each after
 * it opens once the one before is cleared with a star or more. The best
 * stars come from the profile (ProfileRepository's `level_results`).
 */
final readonly class Campaign
{
    /** @param  non-empty-list<string>  $levels  level ids, first to last */
    public function __construct(public array $levels)
    {
        if (count(array_unique($levels)) !== count($levels)) {
            throw new InvalidArgumentException('A level can be on the path only once.');
        }
    }

    /** A level's number on the path, from 1, or null when it is not on it. */
    public function number(string $level): ?int
    {
        $index = array_search($level, $this->levels, true);

        return $index === false ? null : $index + 1;
    }

    /** The level after this one, or null after the last (or off the path). */
    public function next(string $level): ?string
    {
        $number = $this->number($level);

        return $number === null ? null : $this->levels[$number] ?? null;
    }

    /**
     * Every level on the path with its best stars and state, first to last.
     *
     * @param  array<string, int>  $stars  level id => best stars
     * @return list<PathNode>
     */
    public function nodes(array $stars): array
    {
        // Production (docs/ONLINE.md): a level's lock is never stored. It follows from the best
        // stars, which online sync sends up per level and the server merges as each level's
        // best, so a level opened on one phone is open on every phone the player signs in on,
        // and an older copy can never lock it again. A server that hands out the path runs this
        // same rule with the stars it holds:
        //
        //     $open = array_filter($campaign->nodes($serverStars), fn (PathNode $node): bool => $node->playable());
        $nodes = [];
        $open = true;
        $current = false;
        foreach ($this->levels as $index => $level) {
            $won = max(0, min(3, $stars[$level] ?? 0));
            $state = $open ? ($won > 0 ? NodeState::Cleared : NodeState::Open) : NodeState::Locked;
            $isCurrent = $state === NodeState::Open && ! $current;
            $current = $current || $isCurrent;
            $nodes[] = new PathNode($index + 1, $level, $won, $state, $isCurrent);
            $open = $won > 0;
        }

        return $nodes;
    }

    /**
     * Whether a level can be played with these best stars: on the path, and open.
     *
     * @param  array<string, int>  $stars  level id => best stars
     */
    public function unlocked(string $level, array $stars): bool
    {
        $number = $this->number($level);

        return $number !== null && $this->nodes($stars)[$number - 1]->playable();
    }
}
