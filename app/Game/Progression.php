<?php

declare(strict_types=1);

namespace App\Game;

/**
 * The player's long game, in plain PHP: coins and XP from a round, the
 * level an amount of XP reaches (100·n^1.5 XP to go from level n to the
 * next), and the skins a level-up unlocks. Values from config/gulp.php.
 */
final readonly class Progression
{
    /**
     * @param  list<int>  $starBonus  coins for 0, 1, 2 and 3 stars
     * @param  array<int, string>  $unlocks  level => skin id
     */
    public function __construct(
        public int $scorePerCoin,
        public array $starBonus,
        public int $xpBase,
        public float $xpExponent,
        public array $unlocks,
    ) {}

    /** Coins for a round: the score over `scorePerCoin`, plus the bonus for its stars. */
    public function coinsFor(int $score, int $stars): int
    {
        $bonus = $this->starBonus[max(0, min($stars, count($this->starBonus) - 1))] ?? 0;

        return intdiv(max(0, $score), max(1, $this->scorePerCoin)) + $bonus;
    }

    /** XP for a round: its score. */
    public function xpFor(int $score): int
    {
        return max(0, $score);
    }

    /** XP it takes to go from `$level` to the next. */
    public function xpToNext(int $level): int
    {
        return (int) floor($this->xpBase * max(1, $level) ** $this->xpExponent);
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

    /** What a round with this score and stars gives a player who had `$xp`. */
    public function award(int $xp, int $score, int $stars): Award
    {
        // Production (docs/ONLINE.md): nothing here touches the network. The phone banks the
        // result with ProfileRepository::award(), which saves it and hands it to the sync
        // driver. An award is only as honest as the phone that worked it out, so a server that
        // keeps a leaderboard would take each round's score and stars and run this same class:
        //
        //     $expected = $progression->award($serverXp, $round['score'], $round['stars']);
        //     abort_if($claimed['coins'] - $serverCoins > $expected->coins, 422);
        //
        // Stars feed the coin bonus here; the best stars per level are kept by
        // ProfileRepository::recordStars() and merged on the server as each level's best.
        $gained = $this->xpFor($score);
        $before = $this->level($xp);
        $after = $this->level($xp + $gained);

        return new Award($this->coinsFor($score, $stars), $gained, $before, $after, $this->unlocksBetween($before, $after));
    }
}
