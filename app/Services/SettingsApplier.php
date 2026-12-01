<?php

declare(strict_types=1);

namespace App\Services;

use App\Game\Quality;
use App\Game\Settings;
use Vipertecpro\Game3d\Facades\Game3d;
use Vipertecpro\Game3d\Scene;

/**
 * Puts the player's settings into effect: sound and music as game3d's
 * volumes (which the plugin remembers for the next launch), and the
 * quality as a `quality` command in a batch for the running world.
 */
final class SettingsApplier
{
    /** As a world comes up: the volumes, and the quality unless it is `auto`, which every world starts at. */
    public function onWorld(Settings $settings, Scene $batch): Scene
    {
        $this->volumes($settings);

        return $settings->quality === Quality::Auto ? $batch : $this->quality($settings, $batch);
    }

    public function volumes(Settings $settings): void
    {
        Game3d::audio($settings->sound ? 1.0 : 0.0, $settings->music ? 1.0 : 0.0);
    }

    public function quality(Settings $settings, Scene $batch): Scene
    {
        return $batch->quality($settings->quality->value);
    }
}
