<?php

declare(strict_types=1);

namespace App\Services;

use App\Game\Award;
use App\Game\Mode;
use App\Game\Progression;
use App\Game\Purchase;
use App\Game\Quality;
use App\Game\Settings;
use App\Models\LevelResult;
use App\Models\Profile;
use App\Sync\LocalSyncDriver;
use App\Sync\SyncDriver;
use Illuminate\Support\Facades\DB;

/**
 * Loads and saves the player's one profile, making it on first use from
 * config/gulp.php `profile`. The row is kept once loaded, so every tap's
 * settings check is not another query.
 *
 * The phone's SQLite database is the profile's home. Every save raises its
 * `version` and hands it to the SyncDriver, and the first load asks the
 * driver for a newer copy. The default LocalSyncDriver does neither: nothing
 * leaves the phone. The commented "Production" blocks show what each call
 * does once online sync is switched on (docs/ONLINE.md).
 */
final class ProfileRepository
{
    private ?Profile $profile = null;

    public function __construct(private readonly SyncDriver $sync = new LocalSyncDriver) {}

    public function load(): Profile
    {
        if ($this->profile instanceof Profile) {
            return $this->profile;
        }

        $profile = Profile::query()->oldest('id')->first() ?? $this->create();
        $this->sync->pull($profile);

        // Production (GULP_SYNC_DRIVER=http, docs/ONLINE.md): pull() queues App\Sync\SyncProfile
        // and returns at once, so the first frame never waits on the network. On the queue's
        // own thread the job sends this copy with the bearer token from the phone's keystore
        // and takes back the server's merged one:
        //
        //     $merged = Http::baseUrl(config()->string('gulp.sync.api_url'))
        //         ->withToken((string) SecureStorage::get(config()->string('gulp.sync.token_key')))
        //         ->acceptJson()
        //         ->timeout(config()->integer('gulp.sync.timeout'))
        //         ->put('/api/profile', ['version' => $profile->version, 'coins' => $profile->coins, ...])
        //         ->throw()
        //         ->json('profile');
        //
        // When the server's version is higher (the player's other phone saved later), its copy
        // replaces these rows, and screens read it the next time they load the profile. With no
        // connection the job waits in the queue and retries with backoff.

        return $this->profile = $profile;
    }

    /** Save the profile: its version goes up and the sync driver gets the new copy. */
    public function save(Profile $profile): Profile
    {
        $profile->version++;
        $profile->save();
        $this->sync->push($profile);

        // Production (GULP_SYNC_DRIVER=http, docs/ONLINE.md): push() queues App\Sync\SyncProfile,
        // one at a time, so a burst of saves sends the newest copy once. The job PUTs the whole
        // profile (coins, XP, settings, level results, skins) with this version:
        //
        //     Http::baseUrl(config()->string('gulp.sync.api_url'))
        //         ->withToken((string) SecureStorage::get(config()->string('gulp.sync.token_key')))
        //         ->put('/api/profile', ['version' => $profile->version, 'updated_at' => ..., ...]);
        //
        // The token comes from SecureStorage, never from .env or the bundle. A conflict (another
        // phone saved in between) is settled on the server: the later write wins field by field,
        // skins are joined and each level keeps its best. A failed send stays queued and is
        // retried with backoff (gulp.sync.retries, gulp.sync.backoff).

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

        // Production (GULP_SYNC_DRIVER=http, docs/ONLINE.md): the switches travel in the
        // profile's `settings` object, so a new phone signed in to the same player starts with
        // them. save() queues the job, which sends:
        //
        //     Http::withToken((string) SecureStorage::get(config()->string('gulp.sync.token_key')))
        //         ->put(config()->string('gulp.sync.api_url').'/api/profile', [
        //             'version' => $profile->version,
        //             'settings' => ['sound' => $settings->sound, 'music' => $settings->music,
        //                 'haptics' => $settings->haptics, 'quality' => $settings->quality->value],
        //         ]);
        //
        // Settings are last write wins on the server, by updated_at. Offline, the queued job
        // retries with backoff until the server has them.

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

        // Production (GULP_SYNC_DRIVER=http, docs/ONLINE.md): coins, XP and the new skins go up
        // in one versioned PUT from the queued job:
        //
        //     Http::withToken((string) SecureStorage::get(config()->string('gulp.sync.token_key')))
        //         ->put(config()->string('gulp.sync.api_url').'/api/profile', [
        //             'version' => $profile->version, 'coins' => $profile->coins, 'xp' => $profile->xp,
        //             'skins' => [['skin_id' => 'monster-mouth', 'unlocked_at' => '…'], ...],
        //         ]);
        //
        // The server joins skins and keeps the later coins and XP (last write wins); a phone
        // that was offline for a week sends it all when the queue's retry finally gets through.

        return DB::transaction(function () use ($profile, $award): Profile {
            foreach ($award->unlocks as $skin) {
                $this->own($profile, $skin);
            }

            return $this->save($profile);
        });
    }

    /** Own one skin, once, on its own. A round's level-up unlocks go through award() and coins buy one through buySkin(). */
    public function unlockSkin(string $skin): Profile
    {
        $profile = $this->load();
        if ($profile->owns($skin)) {
            return $profile;
        }

        // Production (GULP_SYNC_DRIVER=http, docs/ONLINE.md): the unlock is a row in
        // skin_unlocks, sent in the profile's `skins` list by the queued job:
        //
        //     Http::withToken((string) SecureStorage::get(config()->string('gulp.sync.token_key')))
        //         ->put(config()->string('gulp.sync.api_url').'/api/profile', [
        //             'version' => $profile->version,
        //             'skins' => [['skin_id' => $skin, 'unlocked_at' => now()->toIso8601String()]],
        //         ]);
        //
        // The server's merge is a union: a skin owned on any phone is owned on all of them and
        // is never taken away by an older copy. Offline, the job retries with backoff.

        return DB::transaction(function () use ($profile, $skin): Profile {
            $this->own($profile, $skin);

            return $this->save($profile);
        });
    }

    /**
     * Buy a skin with coins (the Skins screen): when Progression::purchase()
     * says Bought, its price comes off the coins and the skin is owned, in one
     * save. Anything else changes nothing and says why.
     */
    public function buySkin(string $skin): Purchase
    {
        $profile = $this->load();
        $progression = resolve(Progression::class);
        $outcome = $progression->purchase($profile->coins, $skin, $profile->owned_skins);
        if ($outcome !== Purchase::Bought) {
            return $outcome;
        }
        $profile->coins -= $progression->price($skin) ?? 0;

        // Production (GULP_SYNC_DRIVER=http, docs/ONLINE.md): the coins spent and the skin owned
        // go up together in one versioned PUT from the queued job, so a server never sees one
        // without the other:
        //
        //     Http::withToken((string) SecureStorage::get(config()->string('gulp.sync.token_key')))
        //         ->put(config()->string('gulp.sync.api_url').'/api/profile', [
        //             'version' => $profile->version, 'coins' => $profile->coins,
        //             'skins' => [['skin_id' => $skin, 'unlocked_at' => now()->toIso8601String()]],
        //         ]);
        //
        // The server re-checks the purchase with Progression::purchase() against the coins it
        // knows, joins the skin into the player's set (a union: never taken away) and keeps the
        // later coins. Offline, the job retries with backoff until the server has both.

        DB::transaction(function () use ($profile, $skin): void {
            $this->own($profile, $skin);
            $this->save($profile);
        });

        return Purchase::Bought;
    }

    /**
     * Wear a skin the player owns (the Skins screen): it becomes the hole's
     * look in the world. A skin not owned (or unknown) changes nothing, and
     * says so with false.
     */
    public function equipSkin(string $skin): bool
    {
        $profile = $this->load();
        if (! $profile->owns($skin)) {
            return false;
        }
        $profile->equipped_skin = $skin;

        // Production (GULP_SYNC_DRIVER=http, docs/ONLINE.md): the skin worn travels in the
        // profile's `equipped_skin`, so the player's other phone wears it too. save() queues
        // the job, which sends:
        //
        //     Http::withToken((string) SecureStorage::get(config()->string('gulp.sync.token_key')))
        //         ->put(config()->string('gulp.sync.api_url').'/api/profile', [
        //             'version' => $profile->version, 'equipped_skin' => $skin,
        //         ]);
        //
        // The server keeps the later choice (last write wins, by updated_at), and refuses a skin
        // the player doesn't own on the server's own `skins` list (422). Offline, the job retries
        // with backoff.

        $this->save($profile);

        return true;
    }

    /** Keep a level's best stars and, separately, its best score, in a mode (Levels unless said). */
    public function recordStars(string $level, int $stars, int $score = 0, Mode $mode = Mode::Levels): Profile
    {
        $profile = $this->load();
        $best = $this->bestRow($profile, $mode, $level);
        $best->best_stars = max($stars, $best->best_stars);
        $best->best_score = max($score, $best->best_score);

        // Production (GULP_SYNC_DRIVER=http, docs/ONLINE.md): the result goes up in the
        // profile's `levels` list from the queued job:
        //
        //     Http::withToken((string) SecureStorage::get(config()->string('gulp.sync.token_key')))
        //         ->put(config()->string('gulp.sync.api_url').'/api/profile', [
        //             'version' => $profile->version,
        //             'levels' => [['mode' => $mode->value, 'level_id' => $level,
        //                 'best_stars' => $best->best_stars, 'best_score' => $best->best_score]],
        //         ]);
        //
        // The server keeps the best of each level from every phone, so an older copy never
        // lowers a record. Offline, the job retries with backoff.

        return DB::transaction(function () use ($profile, $best): Profile {
            $best->save();
            $profile->unsetRelation('levelResults');

            return $this->save($profile);
        });
    }

    /**
     * Bank a finished round in one save: its award (coins, XP and the skins a
     * level-up unlocked) and its result, kept as the mode's best on the level
     * where it beats it.
     */
    public function bankRound(Award $award, Mode $mode, string $level, int $stars, int $score): Profile
    {
        $profile = $this->load();
        $profile->coins += $award->coins;
        $profile->xp += $award->xp;
        $best = $this->bestRow($profile, $mode, $level);
        $best->best_stars = max($stars, $best->best_stars);
        $best->best_score = max($score, $best->best_score);

        // Production (GULP_SYNC_DRIVER=http, docs/ONLINE.md): a round's whole result goes up in
        // one versioned PUT from the queued job, so a server never sees the coins without the
        // record that earned them:
        //
        //     Http::withToken((string) SecureStorage::get(config()->string('gulp.sync.token_key')))
        //         ->put(config()->string('gulp.sync.api_url').'/api/profile', [
        //             'version' => $profile->version, 'coins' => $profile->coins, 'xp' => $profile->xp,
        //             'skins' => [['skin_id' => 'monster-mouth', 'unlocked_at' => '…'], ...],
        //             'levels' => [['mode' => $mode->value, 'level_id' => $level,
        //                 'best_stars' => $best->best_stars, 'best_score' => $best->best_score]],
        //         ]);
        //
        // The server keeps the later coins and XP (last write wins), joins the skins, and keeps
        // the best of each mode and level from every phone. A server that keeps a leaderboard
        // checks the claim with App\Game\Progression::award() first (see there). Offline, the
        // job waits in the queue and retries with backoff.

        return DB::transaction(function () use ($profile, $award, $best): Profile {
            foreach ($award->unlocks as $skin) {
                $this->own($profile, $skin);
            }
            $best->save();
            $profile->unsetRelation('levelResults');

            return $this->save($profile);
        });
    }

    /** The best score banked in a mode on a level: 0 before its first round. */
    public function best(Mode $mode, string $level): int
    {
        $result = $this->load()->levelResults->first(fn (LevelResult $result): bool => $result->mode === $mode && $result->level_id === $level);

        return $result instanceof LevelResult ? $result->best_score : 0;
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

    /** The row that holds a mode's best on a level, new (and unsaved) before its first result. */
    private function bestRow(Profile $profile, Mode $mode, string $level): LevelResult
    {
        return $profile->levelResults()->firstOrNew(['mode' => $mode, 'level_id' => $level], ['best_stars' => 0, 'best_score' => 0]);
    }

    private function own(Profile $profile, string $skin): void
    {
        $profile->skinUnlocks()->firstOrCreate(['skin_id' => $skin], ['unlocked_at' => now()]);
        $profile->unsetRelation('skinUnlocks');
    }
}
