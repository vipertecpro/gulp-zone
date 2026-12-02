<?php

declare(strict_types=1);

namespace App\Ui;

use Native\Mobile\Edge\SharedValue;

/**
 * Motion the engine runs for the HUD: a tween with no entity and nothing to
 * move is a bar from 0 to 1, eased, whose live progress (`tween.<id>.progress`,
 * through game3d's Live) drives an element's scale, opacity or drop with no
 * PHP while it plays.
 *
 * A bar reads 0 before it first runs and 1 once it has finished, so a pop
 * that must rest at both ends is drawn on two nested elements: the outer
 * one rises over the start, the inner one falls back over the rest, and as
 * their scales (or opacities) multiply the element is at rest at 0 and at 1
 * and only moves while the bar runs (see `rise()` and `settle()`).
 */
final class Motion
{
    /**
     * A tween with no entity and nothing to move: a bar from 0 to 1, eased, with no event at its end unless `$report`.
     *
     * @return array<string, mixed>
     */
    public static function bar(string $id, float $seconds, float $delay = 0.0, string $ease = 'inOut', bool $report = false): array
    {
        return ['cmd' => 'tween', 'id' => $id, 'duration' => $seconds, 'delay' => $delay, 'ease' => $ease] + ($report ? [] : ['report' => false]);
    }

    /** A bar's live progress name, for Live::value(). */
    public static function progress(string $id): string
    {
        return 'tween.'.$id.'.progress';
    }

    /** The outer half of a pop: from 1 up to `$peak` over the first `$share` of the bar, then held. */
    public static function rise(SharedValue $bar, float $peak, float $share = 0.3): SharedValue
    {
        return $bar->interpolate([0.0, $share], [1.0, $peak]);
    }

    /** The inner half: held at 1 over the first `$share`, then back down to 1 / `$peak` by the end, so the pair rests at 1. */
    public static function settle(SharedValue $bar, float $peak, float $share = 0.3): SharedValue
    {
        return $bar->interpolate([$share, 1.0], [1.0, 1.0 / $peak]);
    }

    /** Opacity that comes up over the first `$share` of the bar: hidden before it runs. */
    public static function fadeIn(SharedValue $bar, float $share = 0.15): SharedValue
    {
        return $bar->interpolate([0.0, $share], [0.0, 1.0]);
    }

    /**
     * The thousands separators of a count-up to `$total` drawn with Live
     * digits: for each place a comma follows (3, 6, ...), an opacity that
     * turns on as the count reaches that place. The engine floors the count,
     * so the comma shows with the digit before it and never ahead of it.
     *
     * @return array<int, SharedValue> place => opacity
     */
    public static function thousands(SharedValue $bar, int $total): array
    {
        $commas = [];
        for ($place = 3; 10 ** $place <= $total; $place += 3) {
            $reached = 10 ** $place;
            $commas[$place] = $bar->interpolate([($reached - 0.01) / $total, $reached / $total], [0.0, 1.0]);
        }

        return $commas;
    }

    /** Opacity that goes from `$from` of the bar to its end: gone once it has finished. */
    public static function fadeOut(SharedValue $bar, float $from = 0.6): SharedValue
    {
        return $bar->interpolate([$from, 1.0], [1.0, 0.0]);
    }
}
