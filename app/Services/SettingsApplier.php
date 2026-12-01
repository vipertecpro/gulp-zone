<?php

declare(strict_types=1);

namespace App\Services;

use App\Game\Quality;
use App\Game\Settings;
use App\Scenes\CityLife;
use Vipertecpro\Game3d\Facades\Game3d;
use Vipertecpro\Game3d\Scene;

/**
 * Puts the player's settings into effect: sound and music as game3d's
 * volumes (which the plugin remembers for the next launch), and the
 * quality as a `quality` command in a batch for the running world.
 */
final class SettingsApplier
{
    /** As a world comes up: the volumes, and the quality unless it is `auto`, which every world starts at (with its people thinned out on low). */
    public function onWorld(Settings $settings, Scene $batch, CityLife $life): Scene
    {
        $this->volumes($settings);

        return $settings->quality === Quality::Auto ? $batch : $this->quality($settings, $batch, $life);
    }

    public function volumes(Settings $settings): void
    {
        Game3d::audio($settings->sound ? 1.0 : 0.0, $settings->music ? 1.0 : 0.0);
    }

    /** The quality for the running world; low also stops all but `gulp.life.walkers.low` of its people walking (CityLife::thin). */
    public function quality(Settings $settings, Scene $batch, CityLife $life): Scene
    {
        return $life->thin($batch->quality($settings->quality->value), $settings->quality);
    }
}
