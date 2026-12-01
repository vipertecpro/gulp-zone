<?php

declare(strict_types=1);

namespace App\Game;

use InvalidArgumentException;

/**
 * Gives each playable mode its rules for a level. Solo's limit and clear
 * bonus come from config/gulp.php `modes.solo`; Timed takes the level's own
 * seconds; Levels takes its goal's time limit and ends early on a clear
 * (Play also ends it the moment a size or landmark goal is met, Goal).
 * Battle is not built yet, so asking for it (or Levels on a level with no
 * goal) throws.
 */
final readonly class Modes
{
    public function __construct(
        public int $soloLimit,
        public int $soloClearBonus,
    ) {}

    public function rules(Mode $mode, Level $level): ModeRules
    {
        return match ($mode) {
            Mode::Timed => new ModeRules(Mode::Timed, $level->seconds),
            Mode::Solo => new ModeRules(Mode::Solo, $this->soloLimit, countsUp: true, endsWhenCleared: true, clearBonus: $this->soloClearBonus),
            Mode::Levels => new ModeRules(Mode::Levels, $level->goal->seconds ?? throw new InvalidArgumentException("{$level->name} has no goal to play in Levels."), endsWhenCleared: true),
            Mode::Battle => throw new InvalidArgumentException("{$mode->label()} has no round yet."),
        };
    }
}
