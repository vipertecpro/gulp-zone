<?php

declare(strict_types=1);

namespace App\Services;

use App\Game\Quality;
use App\Game\Settings;
use App\Scenes\CityLife;
use App\Scenes\CityScene;
use Vipertecpro\Game3d\Facades\Game3d;
use Vipertecpro\Game3d\Scene;

/**
 * Puts the player's settings into effect: sound as game3d's effects volume
 * (which the plugin remembers for the next launch), the music loop played or
 * stopped by the Music switch, and the quality as a `quality` command in a
 * batch for the running world.
 *
 * Music off stops the player rather than playing it on at no volume, so a
 * silent loop costs nothing. On, it plays at the volume for where it is
 * heard (MusicSpot); game3d's player plays on from screen to screen and asking
 * again while it plays changes nothing, so every screen can ask.
 */
final class SettingsApplier
{
    /** As a world comes up: the volumes, and the quality unless it is `auto`, which every world starts at (with its people thinned out on low). */
    public function onWorld(Settings $settings, Scene $batch, CityLife $life, MusicSpot $spot = MusicSpot::Menu): Scene
    {
        $this->volumes($settings, $spot);

        return $settings->quality === Quality::Auto ? $batch : $this->quality($settings, $batch, $life);
    }

    public function volumes(Settings $settings, MusicSpot $spot = MusicSpot::Menu): void
    {
        $effects = $settings->sound ? 1.0 : 0.0;
        if (! $settings->music) {
            Game3d::audio($effects);
            Game3d::musicControl('stop');

            return;
        }
        Game3d::audio($effects, config()->float('gulp.music.volume.'.$spot->value));
        Game3d::music(config()->string('gulp.music.folder'), config()->float('gulp.music.fade'));
    }

    /** The quality for the running world; low also stops all but `gulp.life.walkers.low` of its people walking (CityLife::thin). */
    public function quality(Settings $settings, Scene $batch, CityLife $life): Scene
    {
        return $life->thin($batch->quality($settings->quality->value, CityScene::qualityOverrides()), $settings->quality);
    }
}
