<?php

declare(strict_types=1);

namespace App\Game;

/**
 * One move of a mover through the city, as the engine tweens its carrier:
 * from a point to another [x, z] over `duration` seconds from `start`
 * (seconds into the city's repeat, Traffic), at a steady speed (`linear`),
 * pulling away (`in`) or slowing to a stop (`out`). A jump takes no time:
 * back to where it comes in, `hidden` under the ground while it waits.
 */
final readonly class Motion
{
    public const string Steady = 'linear';

    public const string PullAway = 'in';

    public const string Slow = 'out';

    /**
     * @param  array{0: float, 1: float}  $from
     * @param  array{0: float, 1: float}  $to
     */
    public function __construct(
        public float $start,
        public float $duration,
        public array $from,
        public array $to,
        public string $ease = self::Steady,
        public bool $hidden = false,
    ) {}

    /** Whether it takes no time: a jump. */
    public function jumps(): bool
    {
        return $this->duration <= 0.0;
    }

    /**
     * Where it is `$elapsed` seconds after it began, as the engine eases it.
     *
     * @return array{0: float, 1: float}
     */
    public function at(float $elapsed): array
    {
        $share = self::eased($this->ease, $this->duration > 0.0 ? $elapsed / $this->duration : 1.0);

        return [$this->from[0] + ($this->to[0] - $this->from[0]) * $share, $this->from[1] + ($this->to[1] - $this->from[1]) * $share];
    }

    /** game3d's eases: linear, cubic in, cubic out and (for turns) cubic in-out. */
    public static function eased(string $ease, float $share): float
    {
        $share = max(0.0, min(1.0, $share));

        return match ($ease) {
            self::PullAway => $share ** 3,
            self::Slow => 1.0 - (1.0 - $share) ** 3,
            'inOut' => $share < 0.5 ? 4.0 * $share ** 3 : 1.0 - (-2.0 * $share + 2.0) ** 3 / 2.0,
            default => $share,
        };
    }
}
