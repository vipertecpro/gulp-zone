<?php

declare(strict_types=1);

/*
| Gulp Zone's tuning and switches. Starting values from the design, to tune
| on a phone. Level layouts and prop values live in resources/levels/*.json.
*/

return [
    // The level a new round plays: a file in levels_path, without `.json`.
    'level' => env('GULP_LEVEL', 'sunset-square'),

    'levels_path' => resource_path('levels'),

    // The hole plays itself: the demo round (later the home screen's attract mode).
    'autoplay' => (bool) env('GULP_AUTOPLAY', false),

    // A thing fits when its footprint is at most this share of the hole's radius.
    'fit_ratio' => 0.9,

    'combo' => [
        // Seconds within which a second swallow raises the multiplier.
        'window' => 1.2,
        'cap' => 5,
    ],

    'hole' => [
        // How far past the rim the mouth reaches, metres.
        'mouth_margin' => 0.15,
        // The lip round the opening slopes down into it (a funnel), so what tips
        // toward the hole slides in: its width (share of the radius plus
        // metres) and its fall per metre across. Low friction lets things slide.
        'lip_share' => 0.5,
        'lip_extra' => 0.3,
        'lip_slope' => 0.45,
        'rim_friction' => 0.15,
        // The apron's width past the opening, as a share of the radius, plus metres.
        'apron_share' => 1.3,
        'apron_extra' => 1.5,
        // The shaft: a share of the radius plus metres, deep enough for the tallest thing that fits.
        'shaft_share' => 3.5,
        'shaft_extra' => 4.0,
        // The shaft wall's thickness, metres.
        'wall' => 0.6,
        // How long a growth eases, seconds (the camera's pitch is the level's).
        'grow_seconds' => 0.6,
        // The stick: view widths of drag for full speed.
        'stick_radius' => 0.08,
        'stick_accel' => 40.0,
    ],

    /*
    | Online sync: OFF unless GULP_SYNC_DRIVER says `http`. The game is free and
    | offline, and `local` keeps the profile in the phone's SQLite database
    | only. `http` needs App\Sync\HttpSyncDriver uncommented and a server of
    | your own: docs/ONLINE.md. Tokens never go here or in .env: the phone keeps
    | its player's token in SecureStorage under `token_key`.
    */
    'sync' => [
        'driver' => env('GULP_SYNC_DRIVER', 'local'),
        // The server's base URL, e.g. https://api.example.com (no trailing slash).
        'api_url' => env('GULP_API_URL', ''),
        // Seconds to wait for the connection, then for the whole answer.
        'connect_timeout' => (int) env('GULP_SYNC_CONNECT_TIMEOUT', 5),
        'timeout' => (int) env('GULP_SYNC_TIMEOUT', 10),
        // How often a failed sync is tried, and the first wait in seconds (doubled each retry).
        'retries' => (int) env('GULP_SYNC_RETRIES', 5),
        'backoff' => (int) env('GULP_SYNC_BACKOFF', 10),
        // The SecureStorage key the token is kept under (a name, not a secret).
        'token_key' => 'gulp.sync.token',
    ],

    // A new player's profile (the one saved row in `profiles`).
    'profile' => [
        'mode' => 'timed',
        'skin' => 'violet-rim',
        'quality' => 'auto',
    ],

    // The hole skins, in the order the Skins screen shows them.
    'skins' => ['violet-rim', 'monster-mouth', 'alien-maw', 'star-vortex'],

    'progression' => [
        // Coins for a result: the score divided by this, plus the bonus for its stars (0 to 3).
        'score_per_coin' => 10,
        'star_bonus' => [0, 10, 25, 50],
        // XP to go from level n to n + 1: base · n^exponent.
        'xp_base' => 100,
        'xp_exponent' => 1.5,
        // Skins a level unlocks when it is reached.
        'unlocks' => [
            3 => 'monster-mouth',
            6 => 'alien-maw',
            10 => 'star-vortex',
        ],
    ],

    'feedback' => [
        // Seconds that must pass between two buzzes.
        'haptic_gap' => 0.15,
        // Kenney Interface Sounds (CC0), under resources/game3d/sfx.
        'sounds' => [
            'tap' => ['file' => 'sfx/select_001.ogg', 'volume' => 0.7],
            'confirm' => ['file' => 'sfx/confirmation_001.ogg', 'volume' => 0.8],
            'unlock' => ['file' => 'sfx/confirmation_004.ogg', 'volume' => 0.9],
        ],
    ],

    'splash' => [
        // The logo's reveal, seconds: each word drops in (staggered), then the glow comes up.
        'word_seconds' => 0.6,
        'gulp_delay' => 0.05,
        'zone_delay' => 0.25,
        'glow_delay' => 0.55,
        'glow_seconds' => 0.6,
        // From the world's first frame to the switch to Home.
        'hold' => 1.6,
    ],

    'home' => [
        // The orbit round the plaza behind the menu.
        'camera' => [
            'distance' => 38.0,
            'height' => 24.0,
            'spin' => 4.0,
            'fov' => 52.0,
            // Aim below the plaza so the city sits under the logo, clear of the buttons.
            'look' => -6.0,
        ],
        // The edges dimmed for the menu's legibility.
        'vignette' => ['midPoint' => 0.42, 'roundness' => 0.6, 'feather' => 0.55],
        // Seconds the night lifts over as Home shows, and falls over as Play starts.
        'reveal' => 0.9,
        'leave' => 0.35,
    ],
];
