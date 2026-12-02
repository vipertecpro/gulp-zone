<?php

declare(strict_types=1);

namespace App\Providers;

use App\Game\Autopilot;
use App\Game\Campaign;
use App\Game\Level;
use App\Game\LevelLoader;
use App\Game\Modes;
use App\Game\Progression;
use App\Game\PropKind;
use App\Game\Settings;
use App\Game\Traffic;
use App\Game\TrafficRules;
use App\Scenes\CityScene;
use App\Scenes\HoleRig;
use App\Scenes\HomeScene;
use App\Scenes\PropModels;
use App\Scenes\Worlds;
use App\Services\DeviceFeedback;
use App\Services\Feedback;
use App\Services\FeedbackOutput;
use App\Services\ProfileRepository;
use Closure;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

/** Binds the levels' worlds (the menus' city among them), the modes' rules, Levels mode's path, the profile, progression and feedback, from config/gulp.php. */
final class GameServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TrafficRules::class, fn (): TrafficRules => new TrafficRules(
            footprints: $this->footprints(),
            repeat: config()->float('gulp.life.repeat'),
            tick: config()->float('gulp.life.tick'),
            margin: config()->float('gulp.life.margin'),
            gap: config()->float('gulp.life.gap'),
            ease: config()->float('gulp.life.ease'),
            wait: config()->float('gulp.life.wait'),
            spacing: config()->float('gulp.life.spacing'),
            leeway: config()->float('gulp.life.leeway'),
            turn: ['walk' => config()->float('gulp.life.turn.walk'), 'drive' => config()->float('gulp.life.turn.drive')],
        ));
        $this->app->singleton(LevelLoader::class, fn (Application $app): LevelLoader => new LevelLoader(
            config()->string('gulp.levels_path'),
            config()->float('gulp.fit_ratio'),
            $app->make(TrafficRules::class),
            // Working out a city's timing takes a while on a phone: kept once worked out, until its routes,
            // signals or rules change (the key is theirs).
            function (string $key, Closure $plan): Traffic {
                $kept = cache()->get($key);
                if ($kept instanceof Traffic) {
                    return $kept;
                }
                $traffic = $plan();
                cache()->forever($key, $traffic);

                return $traffic;
            },
        ));
        $this->app->singleton(Worlds::class, fn (Application $app): Worlds => new Worlds(
            $app->make(LevelLoader::class),
            config()->string('gulp.level'),
            [
                'mouth_margin' => config()->float('gulp.hole.mouth_margin'),
                'lip_share' => config()->float('gulp.hole.lip_share'),
                'lip_slope' => config()->float('gulp.hole.lip_slope'),
                'rim_friction' => config()->float('gulp.hole.rim_friction'),
                'fall_friction' => config()->float('gulp.hole.fall_friction'),
                'pull_share' => config()->float('gulp.hole.pull_share'),
                'pull_extra' => config()->float('gulp.hole.pull_extra'),
                'pull_strength' => config()->float('gulp.hole.pull_strength'),
                'pull_down' => config()->float('gulp.hole.pull_down'),
                'apron_share' => config()->float('gulp.hole.apron_share'),
                'apron_extra' => config()->float('gulp.hole.apron_extra'),
                'shaft_share' => config()->float('gulp.hole.shaft_share'),
                'shaft_extra' => config()->float('gulp.hole.shaft_extra'),
                'wall' => config()->float('gulp.hole.wall'),
            ],
            [
                'window' => config()->float('gulp.marks.window'),
                'sight' => config()->float('gulp.marks.sight'),
                'ring_glyph' => config()->float('gulp.marks.ring_glyph'),
                'ring_out' => config()->float('gulp.marks.ring_out'),
                'arrow_gap' => config()->float('gulp.marks.arrow_gap'),
                'arrow_size' => config()->float('gulp.marks.arrow_size'),
            ],
            $this->life(),
        ));
        // The menus' city, which Timed and Solo play: Worlds' world for config `level`.
        $this->app->singleton(Level::class, fn (Application $app): Level => $app->make(Worlds::class)->level(config()->string('gulp.level')));
        $this->app->singleton(HoleRig::class, fn (Application $app): HoleRig => $app->make(Worlds::class)->rig(config()->string('gulp.level')));
        $this->app->singleton(CityScene::class, fn (Application $app): CityScene => $app->make(Worlds::class)->city(config()->string('gulp.level')));
        $this->app->singleton(Autopilot::class, fn (Application $app): Autopilot => new Autopilot($app->make(Level::class)));
        $this->app->singleton(HomeScene::class, fn (Application $app): HomeScene => new HomeScene($app->make(CityScene::class)));
        $this->app->singleton(Modes::class, fn (): Modes => new Modes(
            config()->integer('gulp.modes.solo.limit'),
            config()->integer('gulp.modes.solo.clear_bonus'),
        ));
        $this->app->singleton(Campaign::class, fn (): Campaign => new Campaign($this->campaign()));
        $this->app->singleton(ProfileRepository::class);
        $this->app->singleton(Progression::class, fn (): Progression => new Progression(
            xp: $this->formula('xp'),
            coins: $this->formula('coins'),
            curve: [
                'base' => config()->integer('gulp.progression.curve.base'),
                'scale' => config()->integer('gulp.progression.curve.scale'),
                'exponent' => config()->float('gulp.progression.curve.exponent'),
            ],
            unlocks: $this->unlocks(),
            prices: $this->prices(),
        ));
        $this->app->bind(FeedbackOutput::class, DeviceFeedback::class);
        $this->app->singleton(Feedback::class, fn (Application $app): Feedback => new Feedback(
            $app->make(FeedbackOutput::class),
            fn (): Settings => $app->make(ProfileRepository::class)->settings(),
            fn (): float => microtime(true),
            $this->sounds(),
            config()->float('gulp.feedback.haptic_gap'),
        ));
    }

    /**
     * Every moving kind's footprint, [width, length] metres, from the size its model is fitted to.
     *
     * @return array<string, array{0: float, 1: float}>
     */
    private function footprints(): array
    {
        $footprints = [];
        foreach (PropKind::cases() as $kind) {
            if ($kind->moves()) {
                $fit = PropModels::of($kind)->fit;
                $footprints[$kind->value] = [$fit[0], $fit[2]];
            }
        }

        return $footprints;
    }

    /**
     * The living city's tuning (CityLife).
     *
     * @return array{walkers: array{most: int, low: int}, walk_pace: float, stride_offset: float, carrier_depth: float, hidden_depth: float, tick: float, fountain: array<string, mixed>}
     */
    private function life(): array
    {
        $fountain = [];
        foreach (config()->array('gulp.life.fountain') as $key => $value) {
            $fountain[(string) $key] = $value;
        }

        return [
            'walkers' => ['most' => config()->integer('gulp.life.walkers.most'), 'low' => config()->integer('gulp.life.walkers.low')],
            'walk_pace' => config()->float('gulp.life.walk_pace'),
            'stride_offset' => config()->float('gulp.life.stride_offset'),
            'carrier_depth' => config()->float('gulp.life.carrier_depth'),
            'hidden_depth' => config()->float('gulp.life.hidden_depth'),
            'tick' => config()->float('gulp.life.tick'),
            'fountain' => $fountain,
        ];
    }

    /** @return array{base: int, per_percent: int, per_star: int} a round's XP or coins */
    private function formula(string $what): array
    {
        return [
            'base' => config()->integer("gulp.progression.{$what}.base"),
            'per_percent' => config()->integer("gulp.progression.{$what}.per_percent"),
            'per_star' => config()->integer("gulp.progression.{$what}.per_star"),
        ];
    }

    /** @return array<string, int> skin id => coins */
    private function prices(): array
    {
        $prices = [];
        foreach (array_keys(config()->array('gulp.progression.prices')) as $skin) {
            $prices[(string) $skin] = config()->integer("gulp.progression.prices.{$skin}");
        }

        return $prices;
    }

    /** @return non-empty-list<string> level ids, first to last */
    private function campaign(): array
    {
        $levels = [];
        foreach (array_keys(config()->array('gulp.campaign')) as $index) {
            $levels[] = config()->string("gulp.campaign.{$index}");
        }

        return $levels !== [] ? $levels : [config()->string('gulp.level')];
    }

    /** @return array<int, string> level => skin id */
    private function unlocks(): array
    {
        $unlocks = [];
        foreach (array_keys(config()->array('gulp.progression.unlocks')) as $level) {
            $unlocks[(int) $level] = config()->string("gulp.progression.unlocks.{$level}");
        }

        return $unlocks;
    }

    /** @return array<string, array{file: string, volume: float}> */
    private function sounds(): array
    {
        $sounds = [];
        foreach (array_keys(config()->array('gulp.feedback.sounds')) as $cue) {
            $sounds[(string) $cue] = [
                'file' => config()->string("gulp.feedback.sounds.{$cue}.file"),
                'volume' => config()->float("gulp.feedback.sounds.{$cue}.volume"),
            ];
        }

        return $sounds;
    }
}
