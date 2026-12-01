<?php

declare(strict_types=1);

namespace App\Ui;

use Native\Mobile\Edge\SharedValue;
use Vipertecpro\Game3d\Live;
use Vipertecpro\Game3d\Scene;

/**
 * The GULP ZONE wordmark's reveal, run by the engine: three Motion bars,
 * one per word and one for the glow, staggered. The wordmark's scale, opacity and drop are bound to
 * their live progress, so the animation never waits on PHP.
 */
final class Logo
{
    public const string Gulp = 'logo-gulp';

    public const string Zone = 'logo-zone';

    public const string Glow = 'logo-glow';

    /** How far (dp) each word travels as it drops in. */
    public const float Drop = 40.0;

    /** Add the reveal's tweens to a batch, timings from config/gulp.php `splash`. */
    public static function reveal(Scene $batch): Scene
    {
        $word = config()->float('gulp.splash.word_seconds');

        return $batch
            ->push(Motion::bar(self::Gulp, $word, config()->float('gulp.splash.gulp_delay'), 'outBack'))
            ->push(Motion::bar(self::Zone, $word, config()->float('gulp.splash.zone_delay'), 'outBack'))
            ->push(Motion::bar(self::Glow, config()->float('gulp.splash.glow_seconds'), config()->float('gulp.splash.glow_delay')));
    }

    /**
     * What each layer of the wordmark is bound to: the reveal's progress
     * with `$live` (Splash), or still at the end of it without (Home).
     *
     * @return array{gulp: array{scale: SharedValue|float, opacity: SharedValue|float, y: SharedValue|float}, zone: array{scale: SharedValue|float, opacity: SharedValue|float, y: SharedValue|float}, glow: SharedValue|float}
     */
    public static function bindings(?Live $live): array
    {
        if (! $live instanceof Live) {
            $still = ['scale' => 1.0, 'opacity' => 1.0, 'y' => 0.0];

            return ['gulp' => $still, 'zone' => $still, 'glow' => 1.0];
        }

        return [
            'gulp' => self::word($live, self::Gulp, -1.0),
            'zone' => self::word($live, self::Zone, 1.0),
            'glow' => $live->value(Motion::progress(self::Glow)),
        ];
    }

    /**
     * A word grows from 55% and drops in from above (`$from` -1) or rises from below (1), fading in over the first third.
     *
     * @return array{scale: SharedValue, opacity: SharedValue, y: SharedValue}
     */
    private static function word(Live $live, string $tween, float $from): array
    {
        $progress = Motion::progress($tween);

        return [
            'scale' => $live->value($progress, 0.45, 0.55),
            'opacity' => $live->value($progress)->interpolate([0.0, 0.3], [0.0, 1.0]),
            'y' => $live->value($progress, -$from * self::Drop, $from * self::Drop),
        ];
    }
}
