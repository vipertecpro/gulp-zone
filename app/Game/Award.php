<?php

declare(strict_types=1);

namespace App\Game;

/** What a finished round gives: coins, XP, the levels before and after, and any skins a level-up unlocked. */
final readonly class Award
{
    /** @param  list<string>  $unlocks  skin ids */
    public function __construct(
        public int $coins,
        public int $xp,
        public int $levelBefore,
        public int $levelAfter,
        public array $unlocks,
    ) {}

    public function leveledUp(): bool
    {
        return $this->levelAfter > $this->levelBefore;
    }
}
