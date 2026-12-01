<?php

declare(strict_types=1);

namespace App\Services;

use App\Game\Award;
use App\Game\Mode;
use App\Game\Quality;
use App\Game\Settings;
use App\Models\Profile;
use Illuminate\Support\Facades\DB;

/**
 * Loads and saves the player's one profile, making it on first use from
 * config/gulp.php `profile`. The row is kept once loaded, so every tap's
 * settings check is not another query.
 *
 * The phone's SQLite database is the profile's home: `profiles`, with the
 * best result on each level in `level_results` and the skins owned in
 * `skin_unlocks`. Every save raises the profile's `version`.
 */
final class ProfileRepository
{
    private ?Profile $profile = null;

    public function load(): Profile
    {
        if ($this->profile instanceof Profile) {
            return $this->profile;
        }

        $profile = Profile::query()->oldest('id')->first() ?? $this->create();

        return $this->profile = $profile;
    }

    /** Save the profile: its version goes up. */
    public function save(Profile $profile): Profile
    {
        $profile->version++;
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

    /** Bank a round's award: coins and XP added, each skin a level-up unlocked owned once. */
    public function award(Award $award): Profile
    {
        $profile = $this->load();
        $profile->coins += $award->coins;
        $profile->xp += $award->xp;

        return DB::transaction(function () use ($profile, $award): Profile {
            foreach ($award->unlocks as $skin) {
                $this->own($profile, $skin);
            }

            return $this->save($profile);
        });
    }

    /** Own a skin, once: from a level-up (award()) or, from phase E, the Skins screen. */
    public function unlockSkin(string $skin): Profile
    {
        $profile = $this->load();
        if ($profile->owns($skin)) {
            return $profile;
        }

        return DB::transaction(function () use ($profile, $skin): Profile {
            $this->own($profile, $skin);

            return $this->save($profile);
        });
    }

    /** Keep a level's best stars and, separately, its best score. */
    public function recordStars(string $level, int $stars, int $score = 0): Profile
    {
        $profile = $this->load();
        $best = $profile->levelResults()->firstOrNew(['level_id' => $level], ['best_stars' => 0, 'best_score' => 0]);
        $best->best_stars = max($stars, $best->best_stars);
        $best->best_score = max($score, $best->best_score);

        return DB::transaction(function () use ($profile, $best): Profile {
            $best->save();
            $profile->unsetRelation('levelResults');

            return $this->save($profile);
        });
    }

    /** The first launch: a new player from config/gulp.php `profile`, owning and wearing the starting skin. */
    private function create(): Profile
    {
        $skin = config()->string('gulp.profile.skin');

        return DB::transaction(function () use ($skin): Profile {
            $profile = Profile::query()->create([
                'coins' => 0,
                'xp' => 0,
                'equipped_skin' => $skin,
                'mode' => Mode::from(config()->string('gulp.profile.mode')),
                'sound' => true,
                'music' => true,
                'haptics' => true,
                'quality' => Quality::from(config()->string('gulp.profile.quality')),
                'version' => 0,
            ]);
            $this->own($profile, $skin);

            return $profile;
        });
    }

    private function own(Profile $profile, string $skin): void
    {
        $profile->skinUnlocks()->firstOrCreate(['skin_id' => $skin], ['unlocked_at' => now()]);
        $profile->unsetRelation('skinUnlocks');
    }
}
