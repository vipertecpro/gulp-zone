<?php

declare(strict_types=1);

namespace App\Game;

/**
 * The player's long game, in plain PHP: coins and XP from a round, the
 * level an amount of XP reaches (100·n^1.5 XP to go from level n to the
 * next), and the skins a level-up unlocks. Values from config/gulpzone.php.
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
        $unlocked = array_filter($this->unlocks, fn (int $level): bool => $level > $from && $level <= $to, ARRAY_FILTER_USE_KEY);
        ksort($unlocked);

        return array_values($unlocked);
    }

    /** What a round with this score and stars gives a player who had `$xp`. */
    public function award(int $xp, int $score, int $stars): Award
    {
        $gained = $this->xpFor($score);
        $before = $this->level($xp);
        $after = $this->level($xp + $gained);

        return new Award($this->coinsFor($score, $stars), $gained, $before, $after, $this->unlocksBetween($before, $after));
    }
}
