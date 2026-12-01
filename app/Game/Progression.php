<?php

declare(strict_types=1);

namespace App\Game;

/**
 * The player's long game, in plain PHP, from config/gulp.php `progression`:
 *
 * - a round's XP: `xp.base` + `xp.per_percent` for each whole percent of
 *   the block's base points eaten + `xp.per_star` for each star (about 850
 *   for a good round, 310 for a first one);
 * - its coins: `coins.base` + `coins.per_percent` a percent +
 *   `coins.per_star` a star (about 190 for a good round);
 * - the level curve: from level n to n + 1 takes `curve.base` +
 *   `curve.scale`·n^`curve.exponent` XP (level 12 is about ten good rounds);
 * - skins: some unlock when a level is reached (`unlocks`), some are bought
 *   with coins (`prices`), and the first is owned from the start.
 */
final readonly class Progression
{
    /**
     * @param  array{base: int, per_percent: int, per_star: int}  $xp
     * @param  array{base: int, per_percent: int, per_star: int}  $coins
     * @param  array{base: int, scale: int, exponent: float}  $curve
     * @param  array<int, string>  $unlocks  level => skin id
     * @param  array<string, int>  $prices  skin id => coins
     */
    public function __construct(
        public array $xp,
        public array $coins,
        public array $curve,
        public array $unlocks,
        public array $prices,
    ) {}

    /** Coins for a round that ate `$percent` of the block and won `$stars`. */
    public function coinsFor(int $percent, int $stars): int
    {
        return $this->coins['base'] + $this->coins['per_percent'] * $this->percent($percent) + $this->coins['per_star'] * $this->stars($stars);
    }

    /** XP for a round that ate `$percent` of the block and won `$stars`. */
    public function xpFor(int $percent, int $stars): int
    {
        return $this->xp['base'] + $this->xp['per_percent'] * $this->percent($percent) + $this->xp['per_star'] * $this->stars($stars);
    }

    /** XP it takes to go from `$level` to the next. */
    public function xpToNext(int $level): int
    {
        return (int) floor($this->curve['base'] + $this->curve['scale'] * max(1, $level) ** $this->curve['exponent']);
    }

    /** The level `$xp` reaches, from 1. */
    public function level(int $xp): int
    {
        $level = 1;
        $left = max(0, $xp);
        while ($left >= $this->xpToNext($level)) {
            $left -= $this->xpToNext($level);
            $level++;
        }

        return $level;
    }

    /** How far into its level `$xp` is, 0 up to (not including) 1: an XP bar's fill. */
    public function progress(int $xp): float
    {
        $level = $this->level($xp);
        $into = max(0, $xp) - $this->xpAt($level);

        return $into / $this->xpToNext($level);
    }

    /** XP at which `$level` starts. */
    public function xpAt(int $level): int
    {
        $total = 0;
        for ($step = 1; $step < $level; $step++) {
            $total += $this->xpToNext($step);
        }

        return $total;
    }

    /**
     * Skins unlocked by levelling up from `$from` to `$to`, in level order.
     *
     * @return list<string>
     */
    public function unlocksBetween(int $from, int $to): array
    {
        // Production (docs/ONLINE.md): the phone owns what this returns through
        // ProfileRepository::award(), and online sync sends it up in the profile's `skins`
        // list. The server joins skins from every phone, so an unlock earned offline is never
        // lost. A server that wants to check a claim runs this same rule (it is plain PHP):
        //
        //     $earned = $progression->unlocksBetween($progression->level($serverXp), $progression->level($claimedXp));
        //     abort_unless(array_diff($claimedNewSkins, $earned) === [], 422);
        $unlocked = array_filter($this->unlocks, fn (int $level): bool => $level > $from && $level <= $to, ARRAY_FILTER_USE_KEY);
        ksort($unlocked);

        return array_values($unlocked);
    }

    /** What a round that ate `$percent` of the block and won `$stars` gives a player who had `$xp`. */
    public function award(int $xp, int $percent, int $stars): Award
    {
        // Production (docs/ONLINE.md): nothing here touches the network. The phone banks the
        // result with ProfileRepository::bankRound(), which saves it and hands it to the sync
        // driver. An award is only as honest as the phone that worked it out, so a server that
        // keeps a leaderboard would take each round's share eaten and stars and run this same
        // class:
        //
        //     $expected = $progression->award($serverXp, $round['percent'], $round['stars']);
        //     abort_if($claimed['coins'] - $serverCoins > $expected->coins, 422);
        //
        // Stars feed the coins and XP here; the best stars per level are kept by
        // ProfileRepository::bankRound() and merged on the server as each level's best.
        $gained = $this->xpFor($percent, $stars);
        $before = $this->level($xp);
        $after = $this->level($xp + $gained);

        return new Award($this->coinsFor($percent, $stars), $gained, $before, $after, $this->unlocksBetween($before, $after));
    }

    /** The player level that unlocks a skin, or null when no level does. */
    public function unlockLevel(string $skin): ?int
    {
        $level = array_search($skin, $this->unlocks, true);

        return is_int($level) ? $level : null;
    }

    /**
     * Where a player who owns `$owned` and wears `$equipped` stands with
     * `$skin`: wearing it, owning it, able to buy it with coins, or waiting
     * for the level that unlocks it.
     *
     * @param  list<string>  $owned  skin ids
     */
    public function status(string $skin, array $owned, string $equipped): SkinStatus
    {
        return match (true) {
            $skin === $equipped && in_array($skin, $owned, true) => SkinStatus::Equipped,
            in_array($skin, $owned, true) => SkinStatus::Owned,
            $this->price($skin) !== null => SkinStatus::ForSale,
            default => SkinStatus::ByLevel,
        };
    }

    /** The coins a skin costs, or null when coins do not buy it (it is free, or unlocks by level). */
    public function price(string $skin): ?int
    {
        return $this->prices[$skin] ?? null;
    }

    /**
     * Whether a player with `$coins` who owns `$owned` can buy `$skin` now:
     * Bought means the purchase may go ahead (ProfileRepository::buySkin()
     * takes the coins and owns the skin).
     *
     * @param  list<string>  $owned  skin ids
     */
    public function purchase(int $coins, string $skin, array $owned): Purchase
    {
        // Production (docs/ONLINE.md): the rule is plain PHP, so a server that syncs profiles
        // runs it too before it accepts a skin bought offline. The phone sends the new coins and
        // the skin in one versioned PUT; the server re-checks the price against the coins it
        // last knew, plus what the rounds since then earned:
        //
        //     abort_unless($progression->purchase($serverCoins + $earnedSince, $skin, $serverSkins) === Purchase::Bought, 422);
        $price = $this->price($skin);

        return match (true) {
            in_array($skin, $owned, true) => Purchase::Owned,
            $price === null => Purchase::NotForSale,
            $coins < $price => Purchase::TooFewCoins,
            default => Purchase::Bought,
        };
    }

    private function percent(int $percent): int
    {
        return max(0, min(100, $percent));
    }

    private function stars(int $stars): int
    {
        return max(0, min(3, $stars));
    }
}
