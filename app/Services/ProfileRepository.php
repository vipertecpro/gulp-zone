<?php

declare(strict_types=1);

namespace App\Services;

use App\Game\Award;
use App\Game\Mode;
use App\Game\Quality;
use App\Game\Settings;
use App\Models\Profile;

/**
 * Loads and saves the player's one profile row, making it on first use
 * from config/gulpzone.php `profile`. The row is kept once loaded, so
 * every tap's settings check is not another query.
 */
final class ProfileRepository
{
    private ?Profile $profile = null;

    public function load(): Profile
    {
        if ($this->profile instanceof Profile) {
            return $this->profile;
        }

        $skin = config()->string('gulpzone.profile.skin');

        return $this->profile = Profile::query()->oldest('id')->first() ?? Profile::query()->create([
            'coins' => 0,
            'xp' => 0,
            'owned_skins' => [$skin],
            'equipped_skin' => $skin,
            'sound' => true,
            'music' => true,
            'haptics' => true,
            'quality' => Quality::from(config()->string('gulpzone.profile.quality')),
            'mode' => Mode::from(config()->string('gulpzone.profile.mode')),
            'level_stars' => [],
        ]);
    }

    public function save(Profile $profile): Profile
    {
        $profile->save();

        return $this->profile = $profile;
    }

    public function settings(): Settings
    {
        return $this->load()->settings();
    }

    public function saveSettings(Settings $settings): Profile
    {
        $profile = $this->load();
        $profile->sound = $settings->sound;
        $profile->music = $settings->music;
        $profile->haptics = $settings->haptics;
        $profile->quality = $settings->quality;

        return $this->save($profile);
    }

    public function chooseMode(Mode $mode): Profile
    {
        $profile = $this->load();
        $profile->mode = $mode;

        return $this->save($profile);
    }

    /** Bank a round's award: coins and XP added, unlocked skins owned. */
    public function award(Award $award): Profile
    {
        $profile = $this->load();
        $profile->coins += $award->coins;
        $profile->xp += $award->xp;
        $profile->owned_skins = array_values(array_unique([...$profile->owned_skins, ...$award->unlocks]));

        return $this->save($profile);
    }

    /** Keep a level's best stars. */
    public function recordStars(string $level, int $stars): Profile
    {
        $profile = $this->load();
        $profile->level_stars = [$level => max($stars, $profile->level_stars[$level] ?? 0)] + $profile->level_stars;

        return $this->save($profile);
    }
}
