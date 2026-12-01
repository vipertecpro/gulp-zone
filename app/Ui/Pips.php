<?php

declare(strict_types=1);

namespace App\Ui;

/**
 * A bar drawn in pips that fills from one share to another as a Motion bar
 * runs (the XP bar on Results). A bound element can only fade, not grow,
 * so each pip lights over its own stretch of the bar's progress: the pips
 * already full stay lit, the ones the fill never reaches stay dark, and
 * the rest come up one after another as the fill passes them.
 */
final class Pips
{
    /**
     * For each of `$pips` pips, its fixed opacity (1.0 lit, 0.0 dark), or
     * the stretch [start, end] of the bar's progress over which it lights,
     * as the fill goes from `$from` to `$to` (shares, 0 to 1).
     *
     * @return list<float|array{0: float, 1: float}>
     */
    public static function fill(float $from, float $to, int $pips): array
    {
        $from = max(0.0, min(1.0, $from));
        $to = max($from, min(1.0, $to));
        $span = $to - $from;
        $out = [];
        for ($pip = 0; $pip < $pips; $pip++) {
            $start = $pip / $pips;
            $end = ($pip + 1) / $pips;
            if ($end <= $from + 1e-9) {
                $out[] = 1.0;
            } elseif ($start >= $to - 1e-9 || $span <= 0.0) {
                $out[] = 0.0;
            } else {
                $out[] = [round(max(0.0, ($start - $from) / $span), 4), round(min(1.0, ($end - $from) / $span), 4)];
            }
        }

        return $out;
    }
}
