<?php

declare(strict_types=1);

namespace App\Game;

/**
 * How a mode's round runs: how long its clock goes, which way the clock
 * counts, when the round is over, and what clearing the city early is
 * worth. Made by Modes from the level and config/gulp.php `modes`.
 *
 * - Timed: the level's seconds count down, and the round ends at zero.
 * - Solo (Clear): the clock counts up to `limit`, the round ends when the
 *   city is cleared or the limit is reached, and every second left on a
 *   clear is worth `clearBonus` points.
 */
final readonly class ModeRules
{
    public function __construct(
        public Mode $mode,
        public int $limit,
        public bool $countsUp = false,
        public bool $endsWhenCleared = false,
        public int $clearBonus = 0,
    ) {}

    /** The seconds the clock shows `$elapsed` seconds in: what is left, or (counting up) what has gone. */
    public function shown(int $elapsed): int
    {
        $elapsed = max(0, min($elapsed, $this->limit));

        return $this->countsUp ? $elapsed : $this->limit - $elapsed;
    }

    /** Whether the round is over: the clock has run out or, in a mode that ends on a clear, nothing is left to eat. */
    public function over(int $elapsed, int $left): bool
    {
        return $elapsed >= $this->limit || $this->cleared($left);
    }

    /** Whether the city was cleared, in a mode that counts that: nothing left to eat. */
    public function cleared(int $left): bool
    {
        return $this->endsWhenCleared && $left <= 0;
    }

    /** Points for a clear: each second left on the clock is worth `clearBonus`. */
    public function bonus(int $elapsed, int $left): int
    {
        return $this->cleared($left) ? max(0, $this->limit - $elapsed) * $this->clearBonus : 0;
    }

    /** Whether the clock is in its last `$seconds`: a countdown that is nearly out. */
    public function hurrying(int $elapsed, int $seconds): bool
    {
        return ! $this->countsUp && $this->shown($elapsed) <= $seconds;
    }

    /** A clock's seconds as the HUD shows them: 1:30, 0:07. */
    public static function clock(int $seconds): string
    {
        $seconds = max(0, $seconds);

        return intdiv($seconds, 60).':'.str_pad((string) ($seconds % 60), 2, '0', STR_PAD_LEFT);
    }
}
