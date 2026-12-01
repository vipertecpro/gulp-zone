<?php

declare(strict_types=1);

namespace App\Providers;

use App\Game\Autopilot;
use App\Game\Level;
use App\Game\LevelLoader;
use App\Scenes\HoleRig;
use App\Scenes\SunsetSquareScene;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

/** Binds the level being played and the classes that build its scene, from config/gulpzone.php. */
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
    }
}
