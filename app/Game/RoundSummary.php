<?php

declare(strict_types=1);

namespace App\Game;

/**
 * A finished round, as Results shows it: the score (with any clear bonus),
 * the stars, the time, the best score before it, and what it gave (coins,
 * XP from `xpBefore`, the levels before and after, and the skins a level-up
 * unlocked). Play works it out and banks it, then hands it to Results as an
 * array in the navigation data, so it carries only plain values.
 */
final readonly class RoundSummary
{
    /**
     * @param  list<string>  $unlocks  skin ids
     */
    public function __construct(
        public Mode $mode,
        public int $score,
        public int $bonus,
        public int $stars,
        public int $seconds,
        public bool $cleared,
        public int $best,
        public int $coins,
        public int $xpBefore,
        public int $xp,
        public int $levelBefore,
        public int $levelAfter,
        public array $unlocks = [],
    ) {}

    /** A round that finishes like this one and the award it earned, the best score before it given. */
    public static function of(ModeRules $rules, Award $award, int $score, int $bonus, int $stars, int $seconds, bool $cleared, int $best, int $xpBefore): self
    {
        return new self($rules->mode, $score, $bonus, $stars, $seconds, $cleared, $best, $award->coins, $xpBefore, $award->xp, $award->levelBefore, $award->levelAfter, $award->unlocks);
    }

    /** Whether this round beat the best score before it. */
    public function newBest(): bool
    {
        return $this->score > $this->best;
    }

    public function leveledUp(): bool
    {
        return $this->levelAfter > $this->levelBefore;
    }

    /**
     * @return array{mode: string, score: int, bonus: int, stars: int, seconds: int, cleared: bool, best: int, coins: int, xpBefore: int, xp: int, levelBefore: int, levelAfter: int, unlocks: list<string>}
     */
    public function toArray(): array
    {
        return [
            'mode' => $this->mode->value,
            'score' => $this->score,
            'bonus' => $this->bonus,
            'stars' => $this->stars,
            'seconds' => $this->seconds,
            'cleared' => $this->cleared,
            'best' => $this->best,
            'coins' => $this->coins,
            'xpBefore' => $this->xpBefore,
            'xp' => $this->xp,
            'levelBefore' => $this->levelBefore,
            'levelAfter' => $this->levelAfter,
            'unlocks' => $this->unlocks,
        ];
    }

    /**
     * Read back what toArray() made. Anything missing or of the wrong type
     * reads as nothing earned, so a screen opened without a round shows an
     * empty result rather than failing.
     *
     * @param  array<mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $number = static fn (string $key): int => is_int($data[$key] ?? null) ? max(0, $data[$key]) : 0;
        $unlocks = is_array($data['unlocks'] ?? null) ? array_values(array_filter($data['unlocks'], is_string(...))) : [];
        $mode = is_string($data['mode'] ?? null) ? Mode::tryFrom($data['mode']) : null;

        return new self(
            $mode ?? Mode::Timed,
            $number('score'),
            $number('bonus'),
            min(3, $number('stars')),
            $number('seconds'),
            ($data['cleared'] ?? false) === true,
            $number('best'),
            $number('coins'),
            $number('xpBefore'),
            $number('xp'),
            max(1, $number('levelBefore')),
            max(1, $number('levelAfter')),
            $unlocks,
        );
    }
}
