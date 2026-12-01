<?php

declare(strict_types=1);

namespace App\Ui;

use Native\Mobile\Edge\SharedValue;
use Vipertecpro\Game3d\Live;
use Vipertecpro\Game3d\Scene;

/**
 * The GULP ZONE wordmark's reveal, run by the engine: three tweens with
 * nothing to move (bars from 0 to 1, eased), one per word and one for the
 * glow, staggered. The wordmark's scale, opacity and drop are bound to
 * their live progress, so the animation never waits on PHP.
 */
final class Logo
{
    public const string Gulp = 'logo-gulp';

    public const string Zone = 'logo-zone';

    public const string Glow = 'logo-glow';

    /** How far (dp) each word travels as it drops in. */
    public const float Drop = 40.0;

    /** Add the reveal's tweens to a batch, timings from config/gulpzone.php `splash`. */
    public static function reveal(Scene $batch): Scene
    {
        $word = config()->float('gulpzone.splash.word_seconds');

        return $batch
            ->push(self::bar(self::Gulp, $word, config()->float('gulpzone.splash.gulp_delay'), 'outBack'))
            ->push(self::bar(self::Zone, $word, config()->float('gulpzone.splash.zone_delay'), 'outBack'))
            ->push(self::bar(self::Glow, config()->float('gulpzone.splash.glow_seconds'), config()->float('gulpzone.splash.glow_delay'), 'inOut'));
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
            'glow' => $live->value('tween.'.self::Glow.'.progress'),
        ];
    }

    /**
     * A word grows from 55% and drops in from above (`$from` -1) or rises from below (1), fading in over the first third.
     *
     * @return array{scale: SharedValue, opacity: SharedValue, y: SharedValue}
     */
    private static function word(Live $live, string $tween, float $from): array
    {
        $progress = 'tween.'.$tween.'.progress';

        return [
            'scale' => $live->value($progress, 0.45, 0.55),
            'opacity' => $live->value($progress)->interpolate([0.0, 0.3], [0.0, 1.0]),
            'y' => $live->value($progress, -$from * self::Drop, $from * self::Drop),
        ];
    }

    /**
     * A tween with no entity and nothing to move: a bar from 0 to 1, eased, with no event at its end.
     *
     * @return array<string, mixed>
     */
    private static function bar(string $id, float $seconds, float $delay, string $ease): array
    {
        return ['cmd' => 'tween', 'id' => $id, 'duration' => $seconds, 'delay' => $delay, 'ease' => $ease, 'report' => false];
    }
}
