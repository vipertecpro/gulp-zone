# Online sync (optional)

Gulp Zone is free and works offline. Out of the box nothing leaves the phone:
the profile (coins, XP, settings, the best result on each level and the skins
unlocked) lives in the phone's SQLite database and nowhere else.

This page is for anyone who builds on the game and wants players to keep their
progress on a server of their own, for example to carry it to a new phone. The
phone side is written and shipped commented out; the server is yours to build
and run. Nothing here is switched on in the published game.

## How it fits together on the phone

| Piece | What it does |
|---|---|
| `App\Services\ProfileRepository` | The only way in and out of the profile. Every save raises the profile's `version` and calls the sync driver's `push()`; the first load of a launch calls `pull()`. |
| `App\Sync\SyncDriver` | The interface: `push(Profile)` and `pull(Profile)`. Neither may hold up a frame. |
| `App\Sync\LocalSyncDriver` | The default. Does nothing: the SQLite rows are the only copy. |
| `App\Sync\HttpSyncDriver` | Commented out. `push()` and `pull()` queue a `SyncProfile` job; `exchange()` sends the profile and applies the server's answer. |
| `App\Sync\SyncProfile` | Commented out. The offline queue: one job at a time, retried with backoff. |
| `App\Providers\SyncServiceProvider` | Binds the driver `config/gulp.php` `sync.driver` names. `http` throws a `SyncDriverUnavailable` that points here until it is switched on. |

The commented "Production" blocks inside `ProfileRepository` (load, save, the
settings save, award, the skin unlock, the level result) and `Progression`
show what each of those calls does once sync is on.

One round trip does both directions. The job PUTs the phone's whole profile
with its `version`; the server merges it with its own copy and answers with the
result, which replaces the phone's rows. A phone with nothing new still sends
its copy and simply gets the server's newer one back.

- **No waiting.** `push()` and `pull()` only queue the job. On the phone
  NativePHP sets `QUEUE_CONNECTION=database` itself, makes the jobs tables and
  starts its queue worker on its own PHP thread when a job is pushed.
- **Offline.** A queued job survives a closed app and a dead connection. It is
  tried `GULP_SYNC_RETRIES` times, waiting `GULP_SYNC_BACKOFF` seconds and then
  twice as long each time. If every try fails nothing is lost: the next save
  queues a new job, and a job always sends the profile as it is when it runs.
- **Auth.** A Laravel Sanctum token, sent as `Authorization: Bearer …`. The
  phone keeps it in its keystore through NativePHP SecureStorage, under the key
  in `gulp.sync.token_key`. It never goes in `.env`, config or the app bundle.
- **Conflicts** are settled on the server, never on the phone: the later write
  wins field by field (by `updated_at`, then `version`), skins are joined (a skin
  owned on any phone stays owned) and each level keeps its best stars and its
  best score.
- **Merges arrive quietly.** The job writes the server's copy straight to the
  rows. Screens read it the next time they load the profile (the next launch).

## The payload

The phone sends this as the body of `PUT /api/profile`, and the server answers
with the merged copy in the same shape under `profile`:

```json
{
    "version": 42,
    "updated_at": "2026-12-01T18:30:00+00:00",
    "coins": 1250,
    "xp": 4100,
    "equipped_skin": "monster-mouth",
    "mode": "timed",
    "settings": {
        "sound": true,
        "music": false,
        "haptics": true,
        "quality": "auto"
    },
    "levels": [
        { "mode": "timed", "level_id": "sunset-square", "best_stars": 2, "best_score": 48200 }
    ],
    "skins": [
        { "skin_id": "violet-rim", "unlocked_at": "2026-11-30T09:00:00+00:00" },
        { "skin_id": "monster-mouth", "unlocked_at": "2026-12-01T18:29:51+00:00" }
    ]
}
```

| Field | Type | Notes |
|---|---|---|
| `version` | integer | Raised by every save on the phone; the server answers with a higher one. |
| `updated_at` | ISO 8601 | When the phone last saved. Phone clocks can be wrong, so ties fall back to `version`. |
| `coins`, `xp` | integer, ≥ 0 | Last write wins. |
| `equipped_skin`, `mode` | string | Last write wins. `mode` is `levels`, `timed`, `battle` or `solo`. |
| `settings` | object | `sound`, `music`, `haptics` (booleans) and `quality` (`auto`, `low`, `medium`, `high`). Last write wins. |
| `levels` | list | One entry per mode and level played (`mode` is `levels`, `timed` or `solo`): the best of every phone is kept. |
| `skins` | list | One entry per skin owned: the union of every phone, earliest unlock kept. |

Nothing else is sent: no name, email, device id or location.

## A sample server

A plain Laravel app with Sanctum. Players are anonymous: the phone asks for a
player once and keeps the token it gets back. These are starting points to
adapt, not a finished service.

```bash
laravel new gulp-zone-api
cd gulp-zone-api
php artisan install:api          # Sanctum, routes/api.php, the tokens table
php artisan make:model Player -m
php artisan make:model Profile -m
php artisan make:controller PlayerController
php artisan make:controller ProfileController
```

### Migrations

```php
// database/migrations/…_create_players_table.php
Schema::create('players', function (Blueprint $table): void {
    $table->id();
    $table->timestamps();
});

// database/migrations/…_create_profiles_table.php
Schema::create('profiles', function (Blueprint $table): void {
    $table->id();
    $table->foreignId('player_id')->unique()->constrained()->cascadeOnDelete();
    $table->unsignedInteger('version')->default(0);
    $table->json('data');            // the payload above, as last merged
    $table->timestamps();
});
```

### Models

```php
// app/Models/Player.php
final class Player extends Model
{
    use HasApiTokens;

    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }
}

// app/Models/Profile.php
#[Fillable(['version', 'data'])]
final class Profile extends Model
{
    protected function casts(): array
    {
        return ['data' => 'array', 'version' => 'integer'];
    }
}
```

### Routes

```php
// routes/api.php
Route::post('/players', [PlayerController::class, 'store'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::put('/profile', [ProfileController::class, 'update']);
    Route::post('/players/me/token', [PlayerController::class, 'refresh']);
    Route::delete('/players/me', [PlayerController::class, 'destroy']);
});
```

### Controllers

```php
// app/Http/Controllers/PlayerController.php
final class PlayerController
{
    /** A new anonymous player and the token the phone keeps in SecureStorage. */
    public function store(): JsonResponse
    {
        $player = Player::query()->create();

        return response()->json(['token' => $player->createToken('phone')->plainTextToken], 201);
    }

    /** Swap a token that is still valid for a fresh one, before it expires. */
    public function refresh(Request $request): JsonResponse
    {
        $player = $request->user();
        $player->currentAccessToken()->delete();

        return response()->json(['token' => $player->createToken('phone')->plainTextToken]);
    }

    /** Deletion on request: the player, the profile and every token. */
    public function destroy(Request $request): Response
    {
        $player = $request->user();
        $player->tokens()->delete();
        $player->delete();

        return response()->noContent();
    }
}

// app/Http/Controllers/ProfileController.php
final class ProfileController
{
    public function update(Request $request, ProfileMerger $merger): JsonResponse
    {
        $phone = $request->validate([
            'version' => ['required', 'integer', 'min:0'],
            'updated_at' => ['required', 'date'],
            'coins' => ['required', 'integer', 'min:0'],
            'xp' => ['required', 'integer', 'min:0'],
            'equipped_skin' => ['required', 'string', 'max:40'],
            'mode' => ['required', 'in:levels,timed,battle,solo'],
            'settings.sound' => ['required', 'boolean'],
            'settings.music' => ['required', 'boolean'],
            'settings.haptics' => ['required', 'boolean'],
            'settings.quality' => ['required', 'in:auto,low,medium,high'],
            'levels' => ['present', 'array', 'max:500'],
            'levels.*.mode' => ['required', 'in:levels,timed,battle,solo'],
            'levels.*.level_id' => ['required', 'string', 'max:60'],
            'levels.*.best_stars' => ['required', 'integer', 'between:0,3'],
            'levels.*.best_score' => ['required', 'integer', 'min:0'],
            'skins' => ['present', 'array', 'max:100'],
            'skins.*.skin_id' => ['required', 'string', 'max:40'],
            'skins.*.unlocked_at' => ['required', 'date'],
        ]);

        $profile = DB::transaction(function () use ($request, $phone, $merger): Profile {
            $profile = $request->user()->profile()->lockForUpdate()->first();
            $merged = $merger->merge($profile?->data, $phone);

            return $request->user()->profile()->updateOrCreate([], [
                'version' => $merged['version'],
                'data' => $merged,
            ]);
        });

        return response()->json(['profile' => $profile->data]);
    }
}
```

### The merge

```php
// app/Support/ProfileMerger.php
final class ProfileMerger
{
    /**
     * The later write wins field by field; skins are joined and each level
     * keeps its best. The answer always carries a version above both.
     */
    public function merge(?array $server, array $phone): array
    {
        $server ??= $phone;
        $phoneIsLater = [$phone['updated_at'], $phone['version']] >= [$server['updated_at'], $server['version']];
        $later = $phoneIsLater ? $phone : $server;

        return [
            ...$later,
            'version' => max($server['version'], $phone['version']) + 1,
            'updated_at' => now()->toIso8601String(),
            'levels' => $this->bestLevels([...$server['levels'], ...$phone['levels']]),
            'skins' => $this->joinedSkins([...$server['skins'], ...$phone['skins']]),
        ];
    }

    private function bestLevels(array $levels): array
    {
        return collect($levels)->groupBy(fn (array $run): string => $run['mode'].'|'.$run['level_id'])->map(fn ($runs): array => [
            'mode' => $runs->first()['mode'],
            'level_id' => $runs->first()['level_id'],
            'best_stars' => $runs->max('best_stars'),
            'best_score' => $runs->max('best_score'),
        ])->values()->all();
    }

    private function joinedSkins(array $skins): array
    {
        return collect($skins)->sortBy('unlocked_at')->unique('skin_id')->values()->all();
    }
}
```

`updated_at` is compared as text, which orders correctly as long as the phone
sends UTC ISO 8601 times (`toIso8601String()` on a UTC Carbon does). Parse
them with Carbon if your phones may send other offsets.

An award is only as honest as the phone that worked it out. If your server
keeps something players compete on, such as a leaderboard, send each round's
score and stars as well and run the game's own `App\Game\Progression` on the
server before you accept the coins and XP (see the comments in that class).

### Sanctum tokens

Sanctum tokens never expire unless you say so. Set an expiry in
`config/sanctum.php` (`'expiration' => 60 * 24 * 90` for 90 days, in minutes),
and have the phone call `POST /api/players/me/token` now and then while its
token still works, storing the new one in SecureStorage. A phone that lets its
token expire can only start again as a new player, so refresh well before the
expiry.

Serve the API over HTTPS only.

## Deploying the API

Any host that runs a current Laravel app with a database will do, for example:

- Laravel Cloud;
- Laravel Forge with a server from a provider such as DigitalOcean, Hetzner,
  Vultr or AWS;
- any other PHP host with SSH, Composer and a database.

Check the host's current pricing before you choose; this page does not quote
any. Whatever you pick: HTTPS, a real database (not SQLite on a shared disk),
backups you have tested, and rate limits on `POST /api/players`.

## Switching it on in the game

1. Run the server above (or your own that speaks the same payload) and note
   its base URL.
2. Install NativePHP's secure storage plugin, `nativephp/mobile-secure-storage`.
   It is a paid plugin; follow its page in the NativePHP docs (plugins, core,
   secure storage) to add the plugin repository, then:

   ```bash
   composer require nativephp/mobile-secure-storage
   php artisan native:plugin:register nativephp/mobile-secure-storage
   ```

3. Uncomment `app/Sync/HttpSyncDriver.php` and `app/Sync/SyncProfile.php`, and
   the `'http' =>` line in `app/Providers/SyncServiceProvider.php`.
4. In `.env`:

   ```dotenv
   GULP_SYNC_DRIVER=http
   GULP_API_URL=https://api.example.com
   ```

   The timeouts, retries and backoff (`GULP_SYNC_*` in `.env.example`) have
   working defaults. Never add a token here.
5. Give the player a way to sign up, for example a "Back up online" switch in
   Settings. Gulp Zone has no such screen. Its first use asks for a player and
   keeps the token:

   ```php
   $token = Http::baseUrl(config()->string('gulp.sync.api_url'))
       ->acceptJson()
       ->post('/api/players')
       ->throw()
       ->json('token');
   SecureStorage::set(config()->string('gulp.sync.token_key'), (string) $token);
   ```

   Until a token is stored, `exchange()` sends nothing.
6. Add tests: `Http::fake()` the server's answers (a newer copy, a 401, a 500)
   and check the rows the job leaves behind.
7. Rebuild (`php artisan native:run android`), then check on a phone: play
   offline, come back online, and see the server's copy catch up.

To switch it off again, set `GULP_SYNC_DRIVER=local`. The phone keeps its
data; the server keeps its copy until you delete it.

## Your privacy duty once data leaves the phone

With sync off there is nothing to disclose: no data leaves the phone. Once it
is on, you run a service that stores players' data, and you are responsible
for it. At the least:

- **A privacy policy** that says what you store (the payload above, the
  player's random id and token, and the IP addresses your server logs), why,
  where, for how long, and how to ask for deletion. Link it from the store
  listing and from the app.
- **Deletion on request.** `DELETE /api/players/me` above removes the player,
  the profile and every token. Offer it in the app, and act on requests that
  arrive by email too.
- **Store disclosures.** Update the Google Play Data safety form: the app now
  collects app activity (in-game progress) linked to an identifier.
- **The law where your players live,** for example the GDPR in the EU,
  India's DPDP Act and the CCPA in California. Games reach children, so read
  Google Play's Families policy too. This page is not legal advice.
- **Keep it small.** The payload has no names, emails or device ids; keep it
  that way unless you truly need more.

## Later: online Battle

Battle (milestone 2, phase D) is single-player against computer-run holes, and
it is being built so that online play can come later without a rewrite:

- every hole is moved by a `HoleController`: the player's controller, a bot
  controller, and later a remote one;
- the battle rules are plain PHP state, so the same classes can run on the
  server and decide what happened.

A remote controller would take the other players' moves from your server
instead of from a bot. The likely shape: a Laravel Reverb websocket server
next to the API above, NativePHP's free Vibe plugin (`nativephp/mobile-vibe`)
on the phone, and the same Sanctum token to join a private match channel. The
server runs the battle rules and sends positions; the phone draws them and
sends its own stick input. None of this exists yet, and it would need a
server that keeps running between requests, which the sync API above does
not.
