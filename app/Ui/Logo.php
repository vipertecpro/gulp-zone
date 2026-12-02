<?php

declare(strict_types=1);

namespace App\Ui;

/**
 * The GULP ZONE wordmark's drop-in on Splash, run by the phone's own
 * animation (the elements' `animate-*`), not the engine, so it plays while
 * the engine is still loading the city. Hidden, each word is small, clear
 * and off its place; shown, it springs to its place, the words staggered,
 * then the glow comes up. Home's wordmark stands still at the shown state,
 * where Splash's ends.
 */
final class Logo
{
    /** How far (dp) each word travels as it drops in. */
    public const float Drop = 40.0;

    /**
     * Each layer's values, hidden or shown, and the delay (ms) its animation waits.
     *
     * @return array{gulp: array{scale: float, opacity: float, y: float, delay: int}, zone: array{scale: float, opacity: float, y: float, delay: int}, glow: array{opacity: float, delay: int}}
     */
    public static function state(bool $shown): array
    {
        return [
            'gulp' => self::word($shown, -1.0, config()->integer('gulp.splash.gulp_delay_ms')),
            'zone' => self::word($shown, 1.0, config()->integer('gulp.splash.zone_delay_ms')),
            'glow' => ['opacity' => $shown ? 1.0 : 0.0, 'delay' => config()->integer('gulp.splash.glow_delay_ms')],
        ];
    }

    /**
     * A word grows from 55% and drops in from above (`$from` -1) or rises from below (1), fading in.
     *
     * @return array{scale: float, opacity: float, y: float, delay: int}
     */
    private static function word(bool $shown, float $from, int $delay): array
    {
        return $shown
            ? ['scale' => 1.0, 'opacity' => 1.0, 'y' => 0.0, 'delay' => $delay]
            : ['scale' => 0.55, 'opacity' => 0.0, 'y' => $from * self::Drop, 'delay' => $delay];
    }
}
