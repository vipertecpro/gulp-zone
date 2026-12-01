<?php

declare(strict_types=1);

namespace App\Scenes;

use App\Ui\Theme;
use Vipertecpro\Game3d\Scene;

/**
 * The world of a district on Levels mode's path (any level but the menus'
 * city): its city, seen from above its middle, with the menu's dimmed edges
 * turned off (the look outlasts a scene, PLUGIN_ROADMAP D-03). A different
 * district is a different world, so it loads under night: the scene opens
 * covered (a `fade` held at the night colour) and the round lifts it as the
 * camera flies down to the hole (RoundStage::begin).
 */
final readonly class DistrictScene
{
    public function __construct(private CityScene $city) {}

    public function build(): Scene
    {
        $camera = 'gulp.district.camera.';
        $span = max($this->city->span(), 1.0);

        return $this->city
            ->city()
            ->orbitCamera(options: [
                'point' => [0.0, 0.0, 0.0],
                'distance' => round($span * config()->float($camera.'distance'), 2),
                'height' => round($span * config()->float($camera.'height'), 2),
                'look' => 0.0,
                'fov' => config()->float($camera.'fov'),
                'spin' => 0.0,
                'angle' => 0,
            ])
            ->fade(1.0, Theme::Night, over: 0.0);
    }
}
