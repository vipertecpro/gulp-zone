<?php

declare(strict_types=1);

namespace App\NativeComponents;

use App\Scenes\CityScene;
use App\Scenes\HomeScene;
use App\Scenes\Worlds;
use App\Services\ProfileRepository;
use App\Services\SettingsApplier;
use App\Ui\Logo;
use App\Ui\Theme;
use Illuminate\View\View;
use Native\Mobile\Edge\NativeComponent;
use Native\Mobile\Edge\Transition;
use Vipertecpro\Game3d\Facades\Game3d;
use Vipertecpro\Game3d\Live;
use Vipertecpro\Game3d\Scene;

/**
 * The first screen: night from the first frame, the GULP ZONE wordmark
 * dropping in (App\Ui\Logo, run by the engine), while Home's world loads
 * behind the night. Once the world is up and the logo has played, Home
 * takes over the same running world with a fade.
 *
 * The world's own night (its scene's `fade`) holds while it loads; once it
 * is up the screen's night layer alone covers it, so the engine draws and
 * the logo's live values move. At the hand-over the night goes back over
 * the world, Home's menu fades in over it, and Home lifts it off the city.
 */
final class Splash extends NativeComponent
{
    public const string Done = 'splash-done';

    public bool $revealing = false;

    public bool $leaving = false;

    public function world(): Scene
    {
        return resolve(HomeScene::class)->build();
    }

    /** The world is whole (it stays under the night): apply the player's settings, play the logo, and set the clock for Home. */
    public function onReady(string $payload = ''): void
    {
        if ($this->revealing) {
            return;
        }
        $this->revealing = true;
        $batch = Game3d::scene(CityScene::Engine);
        resolve(SettingsApplier::class)->onWorld(resolve(ProfileRepository::class)->settings(), $batch, resolve(Worlds::class)->life(resolve(Worlds::class)->home));
        Logo::reveal($batch->fade(0.0, Theme::Night, over: 0.0))
            ->timer(self::Done, config()->float('gulp.splash.hold'), clock: 'seen')
            ->send();
    }

    public function onTimer(string $payload): void
    {
        $data = json_decode($payload, true);
        if (! is_array($data) || ($data['id'] ?? null) !== self::Done || $this->leaving) {
            return;
        }
        $this->leaving = true;
        // Night over the world again before Home shows it: the 3D view is a surface of its own and
        // does not fade with the screens, so Home's HUD fades in over night and Home lifts it.
        Game3d::scene(CityScene::Engine)->fade(1.0, Theme::Night, over: 0.0)->send();
        $this->replace('/home', transition: Transition::Fade);
    }

    public function render(): View
    {
        // The bindings are made before the element opens: it reads the Live's list then.
        $live = Live::make();

        return view('native.splash', ['live' => $live, 'logo' => Logo::bindings($live)]);
    }
}
