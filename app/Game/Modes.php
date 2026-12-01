<?php

declare(strict_types=1);

namespace App\Game;

use InvalidArgumentException;

/**
 * Gives each playable mode its rules for a level. Solo's limit and clear
 * bonus come from config/gulp.php `modes.solo`; Timed takes the level's own
 * seconds. Levels and Battle are not built yet, so asking for them throws.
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
            default => throw new InvalidArgumentException("{$mode->label()} has no round yet."),
        };
    }
}
