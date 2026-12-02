<?php

declare(strict_types=1);

namespace App\NativeComponents;

use App\Scenes\CityScene;
use App\Scenes\HomeScene;
use Illuminate\View\View;
use Native\Mobile\Attributes\On;
use Native\Mobile\Edge\NativeComponent;
use Native\Mobile\Edge\Transition;
use Vipertecpro\Game3d\Events\SafeArea;
use Vipertecpro\Game3d\Facades\Game3d;
use Vipertecpro\Game3d\Orientation;
use Vipertecpro\Game3d\Scene;

/**
 * The first screen: night from the first frame, and the GULP ZONE wordmark
 * dropping in as soon as the screen is laid out (the element's SafeArea
 * event, its first), run by the phone's own animation so it plays while the
 * engine loads Home's world behind the night (App\Ui\Logo). Once the world
 * is up and the wordmark has shown `gulp.splash.min_seconds`, Home takes
 * over the same running world with a fade and lifts the night off the city.
 * It also gives the game the whole screen, upright, with the status and
 * navigation bars hidden (a swipe from an edge shows them for a moment).
 */
final class Splash extends NativeComponent
{
    public const string Done = 'splash-done';

    public bool $shown = false;

    /** When the wordmark started to show (microtime), or 0.0 before. */
    public float $shownAt = 0.0;

    public bool $leaving = false;

    /** The whole screen, upright: remembered, so the next launch hides the bars before PHP starts. */
    public function mount(): void
    {
        Game3d::screen(Orientation::Portrait, immersive: true);
    }

    public function world(): Scene
    {
        return resolve(HomeScene::class)->build();
    }

    /**
     * The view is laid out: drop the wordmark in.
     *
     * @param  array<string, float|int>  $insets
     * @param  list<array<string, float|int>>  $cutouts
     */
    #[On(SafeArea::class)]
    public function onSafeArea(float $width = 0.0, float $height = 0.0, array $insets = [], array $cutouts = []): void
    {
        if ($this->shown) {
            return;
        }

        $this->shown = true;
        $this->shownAt = microtime(true);
    }

    /** The world is whole (still under the night): go to Home now, or once the wordmark has shown long enough. */
    public function onReady(string $payload = ''): void
    {
        if ($this->leaving) {
            return;
        }

        if (! $this->shown) {
            $this->onSafeArea();
        }

        $left = config()->float('gulp.splash.min_seconds') - (microtime(true) - $this->shownAt);
        if ($left > 0.05) {
            Game3d::scene(CityScene::Engine)->timer(self::Done, $left, clock: 'seen')->send();

            return;
        }

        $this->home();
    }

    public function onTimer(string $payload): void
    {
        $data = json_decode($payload, true);
        if (is_array($data) && ($data['id'] ?? null) === self::Done) {
            $this->home();
        }
    }

    public function render(): View
    {
        return view('native.splash', ['shown' => $this->shown]);
    }

    /** Home takes over the running world, once. */
    private function home(): void
    {
        if ($this->leaving) {
            return;
        }

        $this->leaving = true;
        $this->replace('/home', transition: Transition::Fade);
    }
}
