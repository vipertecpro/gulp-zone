<?php

declare(strict_types=1);

namespace App\Providers;

use App\Game\Autopilot;
use App\Game\Level;
use App\Game\LevelLoader;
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

/** Binds the level being played, the classes that build its scenes, the profile, progression and feedback, from config/gulpzone.php. */
final class GameServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(LevelLoader::class, fn (): LevelLoader => new LevelLoader(
            config()->string('gulpzone.levels_path'),
            config()->float('gulpzone.fit_ratio'),
        ));
        $this->app->singleton(Level::class, fn (Application $app): Level => $app->make(LevelLoader::class)->load(config()->string('gulpzone.level')));
        $this->app->singleton(HoleRig::class, fn (Application $app): HoleRig => new HoleRig(
            $app->make(Level::class)->ladder,
            [
                'mouth_margin' => config()->float('gulpzone.hole.mouth_margin'),
                'lip_share' => config()->float('gulpzone.hole.lip_share'),
                'lip_extra' => config()->float('gulpzone.hole.lip_extra'),
                'lip_slope' => config()->float('gulpzone.hole.lip_slope'),
                'rim_friction' => config()->float('gulpzone.hole.rim_friction'),
                'apron_share' => config()->float('gulpzone.hole.apron_share'),
                'apron_extra' => config()->float('gulpzone.hole.apron_extra'),
                'shaft_share' => config()->float('gulpzone.hole.shaft_share'),
                'shaft_extra' => config()->float('gulpzone.hole.shaft_extra'),
                'wall' => config()->float('gulpzone.hole.wall'),
            ],
        ));
        $this->app->singleton(Autopilot::class, fn (Application $app): Autopilot => new Autopilot($app->make(Level::class)));
        $this->app->singleton(SunsetSquareScene::class, fn (Application $app): SunsetSquareScene => new SunsetSquareScene(
            $app->make(Level::class),
            $app->make(HoleRig::class),
        ));
        $this->app->singleton(HomeScene::class, fn (Application $app): HomeScene => new HomeScene($app->make(SunsetSquareScene::class)));
        $this->app->singleton(ProfileRepository::class);
        $this->app->singleton(Progression::class, fn (): Progression => new Progression(
            config()->integer('gulpzone.progression.score_per_coin'),
            $this->starBonus(),
            config()->integer('gulpzone.progression.xp_base'),
            config()->float('gulpzone.progression.xp_exponent'),
            $this->unlocks(),
        ));
        $this->app->bind(FeedbackOutput::class, DeviceFeedback::class);
        $this->app->singleton(Feedback::class, fn (Application $app): Feedback => new Feedback(
            $app->make(FeedbackOutput::class),
            fn (): Settings => $app->make(ProfileRepository::class)->settings(),
            fn (): float => microtime(true),
            $this->sounds(),
            config()->float('gulpzone.feedback.haptic_gap'),
        ));
    }

    /** @return list<int> coins for 0 to 3 stars */
    private function starBonus(): array
    {
        $bonus = [];
        foreach (array_keys(config()->array('gulpzone.progression.star_bonus')) as $stars) {
            $bonus[] = config()->integer("gulpzone.progression.star_bonus.{$stars}");
        }

        return $bonus;
    }

    /** @return array<int, string> level => skin id */
    private function unlocks(): array
    {
        $unlocks = [];
        foreach (array_keys(config()->array('gulpzone.progression.unlocks')) as $level) {
            $unlocks[(int) $level] = config()->string("gulpzone.progression.unlocks.{$level}");
        }

        return $unlocks;
    }

    /** @return array<string, array{file: string, volume: float}> */
    private function sounds(): array
    {
        $sounds = [];
        foreach (array_keys(config()->array('gulpzone.feedback.sounds')) as $cue) {
            $sounds[(string) $cue] = [
                'file' => config()->string("gulpzone.feedback.sounds.{$cue}.file"),
                'volume' => config()->float("gulpzone.feedback.sounds.{$cue}.volume"),
            ];
        }

        return $sounds;
    }
}
