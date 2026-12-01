<?php

declare(strict_types=1);

namespace App\Services;

use App\Game\Settings;
use Closure;

/**
 * A sound and a buzz for every tap, each only when its setting is on.
 * Buzzes are kept at least `hapticGap` seconds apart, so a burst of taps
 * (or a burst of anything else) never turns into one long rattle.
 *
 * The settings and the clock come in as closures and the output as an
 * interface, so the rules run in a unit test with no phone.
 */
final class Feedback
{
    private ?float $lastBuzzAt = null;

    /**
     * @param  Closure(): Settings  $settings
     * @param  Closure(): float  $clock  seconds
     * @param  array<string, array{file: string, volume: float}>  $sounds  by cue: tap, confirm, unlock
     */
    public function __construct(
        private readonly FeedbackOutput $output,
        private readonly Closure $settings,
        private readonly Closure $clock,
        private readonly array $sounds,
        private readonly float $hapticGap,
    ) {}

    /** Any button. */
    public function tap(): void
    {
        $this->give('tap');
    }

    /** A choice that starts something: Play, Done. */
    public function confirm(): void
    {
        $this->give('confirm');
    }

    /** A reward: a level-up, a new skin. */
    public function unlock(): void
    {
        $this->give('unlock');
    }

    private function give(string $cue): void
    {
        $settings = ($this->settings)();
        $sound = $this->sounds[$cue] ?? null;
        if ($settings->sound && $sound !== null) {
            $this->output->play($sound['file'], $sound['volume']);
        }
        if (! $settings->haptics) {
            return;
        }
        $now = ($this->clock)();
        if ($this->lastBuzzAt !== null && $now - $this->lastBuzzAt < $this->hapticGap) {
            return;
        }
        $this->lastBuzzAt = $now;
        $this->output->vibrate();
    }
}
