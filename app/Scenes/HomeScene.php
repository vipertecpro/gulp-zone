<?php

declare(strict_types=1);

namespace App\Scenes;

use App\Ui\Theme;
use Vipertecpro\Game3d\Scene;

/**
 * The world behind the menus: Sunset Square, its edges dimmed, with the
 * camera slowly circling the plaza. Splash and Home send the very same
 * scene, so Home takes over Splash's running world with no reload.
 *
 * It opens covered in night (a `fade` held at the night colour): Splash
 * keeps it covered while the logo plays, and Home lifts it once it shows.
 */
final readonly class HomeScene
{
    public function __construct(private SunsetSquareScene $city) {}

    public function build(): Scene
    {
        $camera = 'gulpzone.home.camera.';
        $vignette = 'gulpzone.home.vignette.';

        return $this->city
            ->city([
                'midPoint' => config()->float($vignette.'midPoint'),
                'roundness' => config()->float($vignette.'roundness'),
                'feather' => config()->float($vignette.'feather'),
                'color' => Theme::Night,
            ])
            ->orbitCamera(options: [
                'point' => [0.0, 0.0, 0.0],
                'distance' => config()->float($camera.'distance'),
                'height' => config()->float($camera.'height'),
                'look' => config()->float($camera.'look'),
                'fov' => config()->float($camera.'fov'),
                'spin' => config()->float($camera.'spin'),
                'angle' => 0,
            ])
            ->fade(1.0, Theme::Night, over: 0.0);
    }
}
