<?php

declare(strict_types=1);

namespace App\Sync;

/*
| HttpSyncDriver: online sync, written in full and shipped commented out, so
| the game stays free and offline. docs/ONLINE.md has the server it talks to
| and the steps to switch it on (uncomment this class, App\Sync\SyncProfile
| and the `http` line in SyncServiceProvider; install the secure storage
| plugin; set GULP_SYNC_DRIVER=http and GULP_API_URL).
|
| How it works in production:
| - push() and pull() only queue a SyncProfile job, so a tap never waits on
|   the network. On the phone NativePHP runs the `database` queue on its own
|   PHP thread (it sets QUEUE_CONNECTION=database itself); a queued job
|   survives restarts and waits out a dead connection, retried with backoff
|   (gulp.sync.retries and gulp.sync.backoff).
| - The job calls exchange(): one PUT of the phone's whole profile (the
|   payload in docs/ONLINE.md) with its version. The server merges it with
|   its own copy and answers with the result, which replaces the phone's.
| - Conflicts are settled on the server: the later write wins field by field
|   (updated_at, then version), skins are joined (one owned is never lost)
|   and each mode and level keeps its best stars and score.
| - Auth is a Sanctum bearer token kept in the phone's keystore through
|   NativePHP SecureStorage, never in .env, config or the app bundle.
*/

// use App\Game\Mode;
// use App\Game\Quality;
// use App\Models\LevelResult;
// use App\Models\Profile;
// use App\Models\SkinUnlock;
// use Illuminate\Http\Client\PendingRequest;
// use Illuminate\Support\Facades\DB;
// use Illuminate\Support\Facades\Http;
// use Native\Mobile\Facades\SecureStorage;
//
// final readonly class HttpSyncDriver implements SyncDriver
// {
//     public function push(Profile $profile): void
//     {
//         SyncProfile::dispatch();
//     }
//
//     public function pull(Profile $profile): void
//     {
//         SyncProfile::dispatch();
//     }
//
//     /**
//      * Send the phone's copy and take back the server's merged one. A network
//      * error or a 5xx throws, so the queue retries the job later.
//      */
//     public function exchange(Profile $profile): void
//     {
//         $token = SecureStorage::get(config()->string('gulp.sync.token_key'));
//         if ($token === null || $token === '') {
//             return; // Not signed up on the server yet: nothing leaves the phone.
//         }
//
//         $merged = $this->client($token)
//             ->put('/api/profile', $this->payload($profile))
//             ->throw()
//             ->json('profile');
//
//         if (is_array($merged)) {
//             $this->apply($profile, $merged);
//         }
//     }
//
//     private function client(string $token): PendingRequest
//     {
//         return Http::baseUrl(config()->string('gulp.sync.api_url'))
//             ->withToken($token)
//             ->acceptJson()
//             ->connectTimeout(config()->integer('gulp.sync.connect_timeout'))
//             ->timeout(config()->integer('gulp.sync.timeout'));
//     }
//
//     /** @return array<string, mixed> the profile payload docs/ONLINE.md describes */
//     private function payload(Profile $profile): array
//     {
//         return [
//             'version' => $profile->version,
//             'updated_at' => $profile->updated_at?->toIso8601String(),
//             'coins' => $profile->coins,
//             'xp' => $profile->xp,
//             'equipped_skin' => $profile->equipped_skin,
//             'mode' => $profile->mode->value,
//             'settings' => [
//                 'sound' => $profile->sound,
//                 'music' => $profile->music,
//                 'haptics' => $profile->haptics,
//                 'quality' => $profile->quality->value,
//             ],
//             'levels' => $profile->levelResults->map(fn (LevelResult $result): array => [
//                 'mode' => $result->mode->value,
//                 'level_id' => $result->level_id,
//                 'best_stars' => $result->best_stars,
//                 'best_score' => $result->best_score,
//             ])->values()->all(),
//             'skins' => $profile->skinUnlocks->map(fn (SkinUnlock $unlock): array => [
//                 'skin_id' => $unlock->skin_id,
//                 'unlocked_at' => $unlock->unlocked_at->toIso8601String(),
//             ])->values()->all(),
//         ];
//     }
//
//     /**
//      * Take the server's merged copy as the truth. Written straight to the
//      * rows, not through ProfileRepository::save(), so it is not sent back.
//      *
//      * @param  array<string, mixed>  $server
//      */
//     private function apply(Profile $profile, array $server): void
//     {
//         DB::transaction(function () use ($profile, $server): void {
//             $settings = (array) ($server['settings'] ?? []);
//             $profile->forceFill([
//                 'version' => (int) $server['version'],
//                 'coins' => (int) $server['coins'],
//                 'xp' => (int) $server['xp'],
//                 'equipped_skin' => (string) $server['equipped_skin'],
//                 'mode' => Mode::from((string) $server['mode']),
//                 'sound' => (bool) ($settings['sound'] ?? true),
//                 'music' => (bool) ($settings['music'] ?? true),
//                 'haptics' => (bool) ($settings['haptics'] ?? true),
//                 'quality' => Quality::from((string) ($settings['quality'] ?? 'auto')),
//             ])->save();
//             foreach ((array) ($server['levels'] ?? []) as $level) {
//                 $profile->levelResults()->updateOrCreate(
//                     ['mode' => (string) $level['mode'], 'level_id' => (string) $level['level_id']],
//                     ['best_stars' => (int) $level['best_stars'], 'best_score' => (int) $level['best_score']],
//                 );
//             }
//             foreach ((array) ($server['skins'] ?? []) as $skin) {
//                 $profile->skinUnlocks()->firstOrCreate(
//                     ['skin_id' => (string) $skin['skin_id']],
//                     ['unlocked_at' => $skin['unlocked_at']],
//                 );
//             }
//         });
//         $profile->unsetRelation('levelResults')->unsetRelation('skinUnlocks');
//     }
// }
