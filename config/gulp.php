<?php

declare(strict_types=1);

/*
| Gulp Zone's tuning and switches. Starting values from the design, to tune
| on a phone. Level layouts and prop values live in resources/levels/*.json.
*/

return [
    // The city Timed and Solo play (and Home shows): a file in levels_path, without `.json`.
    'level' => env('GULP_LEVEL', 'sunset-square'),

    'levels_path' => resource_path('levels'),

    // Levels mode: the path's levels in order, each a file in levels_path with its own
    // district, time limit and size goal. Each opens once the one before has a star.
    'campaign' => [
        'cone-corner',
        'park-ring',
        'hydrant-lanes',
        'old-town-square',
        'sunset-square',
    ],

    // The hole plays itself: the demo round, for videos and for watching the city on a phone.
    'autoplay' => (bool) env('GULP_AUTOPLAY', false),
    // Seconds between the autopilot's checks that it is still getting somewhere.
    'autopilot_check' => 2.0,

    // City models (resources/game3d/city): cars and vans are drawn in their lighter
    // version from this far from the camera, metres.
    'models' => [
        'lod_distance' => 24.0,
        // How far from the camera each kind is drawn, metres (game3d `far`): the small things and the people
        // stop being drawn (and posed) well before the far side of the city, which the menu's dimmed edges and the
        // round's camera barely show. The big things are always drawn.
        'far' => [
            'cone' => 60.0, 'bollard' => 60.0, 'hydrant' => 60.0, 'bin' => 60.0, 'mailbox' => 60.0, 'planter' => 65.0,
            'person' => 70.0, 'scooter' => 70.0, 'bench' => 70.0, 'lamp' => 85.0, 'food_cart' => 90.0, 'bus_shelter' => 90.0,
            'tree' => 110.0, 'car' => 110.0, 'van' => 110.0, 'bus' => 110.0,
        ],
    ],

    // A thing fits when its footprint is at most this share of the hole's radius.
    'fit_ratio' => 0.9,

    'combo' => [
        // Seconds within which a second swallow raises the multiplier.
        'window' => 1.2,
        'cap' => 5,
    ],

    'modes' => [
        // Solo (Clear): the clock counts up to `limit` seconds; a clear before then is
        // worth `clear_bonus` points for every second left. Timed takes the level's seconds.
        'solo' => ['limit' => 180, 'clear_bonus' => 100],
    ],

    'round' => [
        // Seconds the camera flies from Home's orbit down to the hole; the clock starts as it lands.
        'fly' => 1.2,
        // How long the GO! banner and the end banner pop for, seconds.
        'banner' => 0.5,
        // A score pop as a thing goes down, a combo pop as the multiplier steps up, seconds.
        'pop' => 0.35,
        // A countdown turns amber and pulses for its last seconds.
        'hurry' => 10,
        // From the end of a round (the clock out, or the city cleared) to Results, seconds.
        'results_after' => 1.6,
    ],

    'level_select' => [
        // How dark the city goes behind the path (the element's `dim`, 0 to 1).
        'dim' => 0.45,
        // The next level's marker pops in, seconds after the path shows, and for how long.
        'pop_at' => 0.35,
        'pop' => 0.5,
    ],

    // A district on Levels mode's path opens seen from above its middle, then the camera
    // flies down to the hole: its distance and height, as shares of the map's longer side.
    'district' => [
        'camera' => ['distance' => 0.75, 'height' => 0.6, 'fov' => 52.0],
    ],

    'results' => [
        // How dark the world goes behind Results (0 to 1, the element's `dim`).
        'dim' => 0.72,
        // When each part of the tally plays, seconds after Results shows, and for how long.
        'stars_at' => 0.35,
        'star_gap' => 0.3,
        'star_seconds' => 0.45,
        'score_at' => 0.2,
        'score_seconds' => 1.2,
        'coins_at' => 1.4,
        'coins_seconds' => 0.9,
        'xp_at' => 2.1,
        'xp_seconds' => 0.9,
        // A level-up: the badge pops, then the bar fills again from the new level's start.
        'level_up_seconds' => 0.5,
        'refill_seconds' => 0.8,
        // How many segments the XP bar is drawn in.
        'xp_pips' => 20,
        // Each star lands with this sound (Kenney Interface Sounds, CC0).
        'star_sound' => ['file' => 'sfx/pluck_001.ogg', 'volume' => 0.8],
    ],

    'hole' => [
        // How far past the lip's outer edge the mouth reaches, metres.
        'mouth_margin' => 0.15,
        // The lip round the opening slopes down into it (a funnel), so what tips
        // toward the hole slides in: its width past the opening (a share of the
        // radius, so the funnel keeps its shape at every size) and its fall per
        // metre across. Low friction lets things slide. The funnel model
        // (resources/game3d/hole/funnel.glb) is made for this share: a test checks.
        'lip_share' => 0.5,
        'lip_slope' => 0.45,
        'rim_friction' => 0.15,
        // A thing on its way in (over the hole's apron and lip) grips this much, little,
        // so the moving hole slides under it rather than carrying it along.
        'fall_friction' => 0.2,
        // The hole's pull (game3d 2.4) on what the mouth has taken: its reach (a share of
        // the radius plus metres; a lamp's middle while one end is in the mouth), and how
        // hard it draws across to the middle and down, m/s². Across just beats the grip
        // above (0.2 × 9.81): enough to draw a lamp in by one end, too little to carry one
        // lying across the opening along with the hole, so the hole moving along it tips it in.
        'pull_share' => 2.0,
        'pull_extra' => 1.5,
        'pull_strength' => 3.5,
        'pull_down' => 3.0,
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
        // The stick: view widths of drag for full speed, how fast the hole gets up to
        // speed (m/s²), and how fast it turns to face where it goes (degrees a second).
        'stick_radius' => 0.08,
        'stick_accel' => 40.0,
        'stick_turn' => 540.0,
    ],

    // The hole kept in sight under or behind something too big for it (App\Scenes\HoleMarks).
    'marks' => [
        // The window cut over the hole through the biggest things: radii past the lip.
        'window' => 0.9,
        // How fast the camera's sight line keeps up with the hole, m/s.
        'sight' => 80.0,
        // The rim's outline: the ring glyph's width as a share of its label's size (Inter's
        // ○), and how far past the lip its outer edge reaches, in radii (over the rim glow).
        'ring_glyph' => 0.66,
        'ring_out' => 0.12,
        // The heading arrow: how far past the lip and how big, in radii.
        'arrow_gap' => 0.4,
        'arrow_size' => 1.1,
        // While covered, the camera tips up this many degrees and comes in to this share
        // of its distance, over these seconds.
        'tip' => 20.0,
        'closer' => 0.85,
        'tip_seconds' => 0.5,
    ],

    // The living city (App\Scenes\CityLife): people walking and traffic driving through on the
    // routes in each level file, and the fountain running. All of it moves in the engine, timed
    // once as a level loads (App\Game\Traffic).
    'life' => [
        // Walkers a city may have, each one animated (a test holds every level file to `most`),
        // and how many keep walking on low quality: the rest stand where they started.
        'walkers' => ['most' => 30, 'low' => 12],
        // The walk clip's own pace, m/s: a walker's clip plays at its speed over this, so its
        // feet keep up with the ground. Each walker's stride starts this many seconds after the
        // last one's (wrapping at a second), so a crowd is out of step.
        'walk_pace' => 1.0,
        'stride_offset' => 0.37,
        // Every mover's moves repeat after `repeat` seconds (a whole number of signal cycles);
        // the engine's clock hands out each `tick`'s moves as it starts, so nothing drifts.
        'repeat' => 120.0,
        'tick' => 30.0,
        // Metres kept between a mover and another's way where they cross, and before a stop.
        'margin' => 0.6,
        // Metres between vehicles in a lane, bumper to bumper.
        'gap' => 2.5,
        // Metres a vehicle slows to a stop over at a red, and pulls away over.
        'ease' => 6.0,
        // Seconds a mover waits out of sight at least before it comes in again, and between
        // walkers coming in on one way.
        'wait' => 1.0,
        'spacing' => 2.0,
        // The share a walking way's speed may change by so its people meet their crossings' greens.
        'leeway' => 0.2,
        // A mover turns to its next leg over at most this many seconds at a corner.
        'turn' => ['walk' => 0.35, 'drive' => 0.6],
        // How far under the ground the movers' carriers run, metres (out of sight), and how deep
        // a mover waits to come in again: far enough down that no camera ever draws it.
        'carrier_depth' => 0.3,
        'hidden_depth' => 1000.0,
        // The fountain's spray (a game3d particle effect on top of its column).
        'fountain' => [
            'count' => 80,
            'life' => 1.1,
            'velocity' => [0.0, 4.2, 0.0],
            'spread' => [1.3, 0.6, 1.3],
            'gravity' => [0.0, -9.81, 0.0],
            'size' => 0.24,
            'sizeEnd' => 0.12,
            'shape' => 'dot',
            'color' => '#f2fbff',
            'colorEnd' => '#7cc6ee',
            'alpha' => 1.0,
            'alphaEnd' => 0.35,
            'blend' => 'alpha',
        ],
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

    // What every quality preset leaves out (game3d's `quality` overrides, kept through
    // auto's steps): no ambient occlusion, which drew a fine hatching across the flat
    // sand and lawns on the phone, and which a flat-shaded city does not need.
    'graphics' => [
        'overrides' => ['contactShadows' => false],
    ],

    // The hole skins, in the order the Skins screen shows them.
    'skins' => ['violet-rim', 'monster-mouth', 'alien-maw', 'star-vortex'],

    'skin_shop' => [
        // How dark the city goes behind the Skins screen (the element's `dim`, 0 to 1).
        'dim' => 0.6,
        // A skin just bought pops on the stage (seconds), and NEW SKIN! fades after `banner_hold`.
        'pop' => 0.5,
        'banner_hold' => 1.4,
    ],

    'progression' => [
        // A round's XP: base, plus per_percent for each whole percent of the block's base
        // points eaten, plus per_star for each star. About 850 for a good round, 310 for a first.
        'xp' => ['base' => 200, 'per_percent' => 10, 'per_star' => 100],
        // A round's coins, the same way (about 190 for a good round).
        'coins' => ['base' => 50, 'per_percent' => 2, 'per_star' => 25],
        // XP to go from level n to n + 1: base + scale · n^exponent (level 12 takes about
        // ten good rounds, level 40 about 150).
        'curve' => ['base' => 300, 'scale' => 30, 'exponent' => 1.5],
        // Skins a player level unlocks when it is reached.
        'unlocks' => [
            12 => 'alien-maw',
        ],
        // Skins bought with coins on the Skins screen. Violet Rim is owned from the start.
        'prices' => [
            'monster-mouth' => 500,
            'star-vortex' => 4000,
        ],
    ],

    'music' => [
        // game3d's music player plays every track in resources/game3d/<folder>: one loop,
        // Loop Town by Fupi (OpenGameArt, CC0). It plays on from screen to screen.
        'folder' => 'music',
        // Seconds it fades in over as it starts (and each time the loop comes round).
        'fade' => 1.5,
        // Its volume, 0 to 1: on the menus, and lower in a round, where the hole's growth and the clock matter more.
        'volume' => [
            'menu' => 0.7,
            'round' => 0.45,
        ],
        // As the hole grows a size, the music dips under the moment: dB, then seconds.
        'grow_duck' => ['db' => -8.0, 'attack' => 0.05, 'hold' => 0.6, 'release' => 0.5],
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
        // The wordmark drops in as soon as the screen is laid out (App\Ui\Logo):
        // each word springs into place over drop_ms, staggered, then the glow comes up.
        'drop_ms' => 600,
        'gulp_delay_ms' => 50,
        'zone_delay_ms' => 220,
        'glow_delay_ms' => 450,
        // Home takes over once the city has loaded and the wordmark has shown at least this long.
        'min_seconds' => 1.0,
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
        // Seconds the night lifts over as a screen shows the world, and falls over
        // before the world is reset (Play again, Restart, Home from a round).
        'reveal' => 0.5,
        'leave' => 0.35,
    ],
];
