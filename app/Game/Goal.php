<?php

declare(strict_types=1);

namespace App\Game;

/**
 * What a level in Levels mode asks, in its time limit, and how its stars
 * are won. The first star is the goal met; the other two:
 *
 * - Eat (a share of the block's base points): a larger share by the end,
 *   so the round runs on to the clock (or a clear) after the goal is met;
 *   `two` and `three` are shares.
 * - Size (the hole grows to `size`) and Landmark (the hole eats it): time
 *   to spare, so the round ends the moment the goal is met; `two` and
 *   `three` are seconds still on the clock then.
 *
 * Read from a level file's `goal` (see LevelLoader).
 */
final readonly class Goal
{
    public function __construct(
        public GoalKind $kind,
        public int $seconds,
        public float $two,
        public float $three,
        public float $share = 0.0,
        public int $size = 0,
        public ?PropKind $landmark = null,
    ) {}

    /** Whether a round has met the goal yet. */
    public function met(Level $level, Round $round): bool
    {
        return match ($this->kind) {
            GoalKind::Eat => $this->eaten($level, $round) >= $this->share - 1e-9,
            GoalKind::Size => $level->ladder->at($round->basePoints)->number >= $this->size,
            GoalKind::Landmark => $this->landmark instanceof PropKind && $round->ate($this->landmark),
        };
    }

    /** Whether meeting the goal ends the round: a race for time (size, landmark), not for a share. */
    public function endsWhenMet(): bool
    {
        return $this->kind !== GoalKind::Eat;
    }

    /** The share of the block's base points a round has eaten, 0 to 1. */
    public function eaten(Level $level, Round $round): float
    {
        return min(1.0, $round->basePoints / max(1, $level->totalBasePoints()));
    }

    /** Stars for a round as it ends, `$secondsLeft` on the clock when the goal was met (size and landmark): 0 when it was not met. */
    public function stars(Level $level, Round $round, int $secondsLeft): int
    {
        // Production (docs/ONLINE.md): the phone keeps each level's best stars with
        // ProfileRepository::bankRound(), and online sync sends them up in the profile's `levels`
        // list, where the server keeps the best from every phone. The rule is plain PHP, so a
        // server that ranks players can check a claimed result against the round it was sent:
        //
        //     $stars = $goal->stars($level, $round, $secondsLeft);
        //     abort_if($claimed['best_stars'] > $stars, 422);
        if (! $this->met($level, $round)) {
            return 0;
        }
        $measure = $this->kind === GoalKind::Eat ? $this->eaten($level, $round) : (float) $secondsLeft;

        return match (true) {
            $measure >= $this->three - 1e-9 => 3,
            $measure >= $this->two - 1e-9 => 2,
            default => 1,
        };
    }

    /**
     * How far the round has come toward the goal, 0 to 1, for the HUD's bar:
     * the share eaten against the goal's, the base points against the size's,
     * or (a landmark) against the size that swallows it, full once it is eaten.
     */
    public function progress(Level $level, Round $round): float
    {
        if ($this->met($level, $round)) {
            return 1.0;
        }
        $toward = fn (int $points): float => $points <= 0 ? 1.0 : min(1.0, $round->basePoints / $points);

        return match ($this->kind) {
            GoalKind::Eat => min(1.0, $this->eaten($level, $round) / max(1e-9, $this->share)),
            GoalKind::Size => $toward($level->ladder->tiers[$this->size - 1]->growsAt ?? 0),
            GoalKind::Landmark => min(0.95, $toward($this->landmarkTier($level)->growsAt ?? 0)),
        };
    }

    /** The smallest size that swallows the landmark, or null when the goal has none. */
    public function landmarkTier(Level $level): ?Tier
    {
        return $this->landmark instanceof PropKind ? $level->ladder->smallestFitting($level->type($this->landmark)->size) : null;
    }

    /** The goal as a line: "Eat 40% of the block", "Grow to size 2", "Eat the bus shelter". */
    public function sentence(): string
    {
        return match ($this->kind) {
            GoalKind::Eat => 'Eat '.self::percent($this->share).' of the block',
            GoalKind::Size => "Grow to size {$this->size}",
            GoalKind::Landmark => 'Eat the '.($this->landmark?->label() ?? 'landmark'),
        };
    }

    /**
     * What each star asks, for the goal card.
     *
     * @return array{1: string, 2: string, 3: string}
     */
    public function starRules(): array
    {
        if ($this->kind === GoalKind::Eat) {
            return [1 => self::percent($this->share), 2 => self::percent($this->two), 3 => self::percent($this->three)];
        }
        $left = static fn (float $seconds): string => ModeRules::clock((int) $seconds).' left';

        return [1 => 'In time', 2 => $left($this->two), 3 => $left($this->three)];
    }

    /** The HUD's short status beside the goal's bar: the share eaten, the size, or what the landmark needs. */
    public function status(Level $level, Round $round): string
    {
        $tier = $level->ladder->at($round->basePoints)->number;

        return match ($this->kind) {
            GoalKind::Eat => self::percent($this->eaten($level, $round), floor: true).' / '.self::percent($this->share),
            GoalKind::Size => "SIZE {$tier} / {$this->size}",
            GoalKind::Landmark => $tier >= ($this->landmarkTier($level)->number ?? 0) ? 'SWALLOW IT!' : 'NEEDS SIZE '.($this->landmarkTier($level)->number ?? 0),
        };
    }

    /** A share as a whole percent: 0.4 is "40%" (rounded, or floored so the HUD never claims a share not yet eaten). */
    public static function percent(float $share, bool $floor = false): string
    {
        $percent = $share * 100;

        return (int) ($floor ? floor($percent + 1e-9) : round($percent)).'%';
    }
}
