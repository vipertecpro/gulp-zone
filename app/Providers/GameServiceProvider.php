<?php

declare(strict_types=1);

namespace App\Providers;

use App\Game\Autopilot;
use App\Game\Level;
use App\Game\LevelLoader;
use App\Game\Modes;
use App\Game\Progression;
use App\Game\Settings;
use App\Scenes\HoleRig;
use App\Scenes\HomeScene;
use App\Scenes\SunsetSquareScene;
use App\Services\DeviceFeedback;
use App\Services\Feedback;
use App\Services\FeedbackOutput;
use App\Services\ProfileRepository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

/** Binds the level being played, the modes' rules, the classes that build its scenes, the profile, progression and feedback, from config/gulp.php. */
final class GameServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(LevelLoader::class, fn (): LevelLoader => new LevelLoader(
            config()->string('gulp.levels_path'),
            config()->float('gulp.fit_ratio'),
        ));
        $this->app->singleton(Level::class, fn (Application $app): Level => $app->make(LevelLoader::class)->load(config()->string('gulp.level')));
        $this->app->singleton(HoleRig::class, fn (Application $app): HoleRig => new HoleRig(
            $app->make(Level::class)->ladder,
            [
                'mouth_margin' => config()->float('gulp.hole.mouth_margin'),
                'lip_share' => config()->float('gulp.hole.lip_share'),
                'lip_extra' => config()->float('gulp.hole.lip_extra'),
                'lip_slope' => config()->float('gulp.hole.lip_slope'),
                'rim_friction' => config()->float('gulp.hole.rim_friction'),
                'apron_share' => config()->float('gulp.hole.apron_share'),
                'apron_extra' => config()->float('gulp.hole.apron_extra'),
                'shaft_share' => config()->float('gulp.hole.shaft_share'),
                'shaft_extra' => config()->float('gulp.hole.shaft_extra'),
                'wall' => config()->float('gulp.hole.wall'),
            ],
        ));
        $this->app->singleton(Modes::class, fn (): Modes => new Modes(
            config()->integer('gulp.modes.solo.limit'),
            config()->integer('gulp.modes.solo.clear_bonus'),
        ));
        $this->app->singleton(Autopilot::class, fn (Application $app): Autopilot => new Autopilot($app->make(Level::class)));
        $this->app->singleton(SunsetSquareScene::class, fn (Application $app): SunsetSquareScene => new SunsetSquareScene(
            $app->make(Level::class),
            $app->make(HoleRig::class),
        ));
        $this->app->singleton(HomeScene::class, fn (Application $app): HomeScene => new HomeScene($app->make(SunsetSquareScene::class)));
        $this->app->singleton(ProfileRepository::class);
        $this->app->singleton(Progression::class, fn (): Progression => new Progression(
            config()->integer('gulp.progression.score_per_coin'),
            $this->starBonus(),
            config()->integer('gulp.progression.xp_base'),
            config()->float('gulp.progression.xp_exponent'),
            $this->unlocks(),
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

    /** @return list<int> coins for 0 to 3 stars */
    private function starBonus(): array
    {
        $bonus = [];
        foreach (array_keys(config()->array('gulp.progression.star_bonus')) as $stars) {
            $bonus[] = config()->integer("gulp.progression.star_bonus.{$stars}");
        }

        return $bonus;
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
