# Changelog

Every release of Gulp Zone, newest first. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the versions
follow [Semantic Versioning](https://semver.org).

## [Unreleased]

### Added

- Gulp Zone's own app icon in place of NativePHP's default, and a logo at
  the top of the README, both drawn from code (art/brand.swift).
  - The icon is drawn to its edge in one edge colour, and config/game3d.php
    has game3d paint the layer behind it the same, not NativePHP's white.

- Through traffic, in place of people and vehicles going round in circles:
  - everyone comes in from off the map and leaves off it again, then goes
    back out of sight to wait for its next time through;
  - cars, vans, the bus and scooters (each with a rider standing on it)
    drive straight through in their lanes, both ways,
    and keep to fixed-time signals: one that can't clear a junction or a
    zebra on its green slows to a stop, waits and pulls away;
  - people walk the pavements and cross on zebras while the lanes wait,
    each way at its own speed, timed so they never have to stop;
  - App\Game\Traffic works out every mover's timing once as a level loads
    (cached on the phone), and an engine clock hands each 30 s tick's moves
    to the carriers, so nothing drifts, however long Home is left;
  - Pest tests follow every mover through the whole 120 s repeat in every
    level and check no two ever touch, and that every road is crossed on a
    zebra.
- Sunset Square is 96 m across instead of 56: the old square in the middle
  with its streets now pedestrian, a ring of two-lane roads round it with
  four junctions and green waves, and shops, trees and lamps beyond.
- Zebra crossings drawn on the ground.

### Changed

- The game takes the whole screen from its first launch: the status and
  navigation bars are hidden (a swipe from an edge shows them for a moment)
  and stay hidden while a popup is open, set by `game3d.screen` in
  config/game3d.php, and the menus' top bars keep clear of the camera's
  punch hole (game3d 2.7.0).
- Every popup (Settings, Pause, a level's card, a new skin) is one design,
  drawn in the screen itself: a dimmed backdrop that takes any stray tap,
  the card centred, the ribbon title and a close button; the phone's back
  closes it. Pause uses Settings' rows for sound, music and haptics.
- Marked a game in its manifest (`android:appCategory`), so Android's Game
  Mode and the phone's own game tools treat it as one: on the OnePlus, its
  Games app now attaches to it.
- The splash drops the wordmark in as soon as the screen is laid out, while
  the city loads, and Home takes over once the city is up and the wordmark
  has shown a second. The city fades up in 0.5 s (was 0.9). On a OnePlus
  release-style build, Home shows about 2 seconds after the tap (was 3).
- The Levels path ends in a trophy, gold once every level is cleared, so
  both rows are full, and it keeps clear of the screen's edges.
- Home: Levels on the left, Skins on the right.
- The README screenshots and animation are new full-screen captures from a
  OnePlus phone.
- Release builds: R8 shrinking, resource stripping and obfuscation, with the
  mapping file and line numbers for crash reports, checked on the OnePlus
  (play, pause, settings saved across a restart); launcher and splash
  images as WebP; the Android theme in the game's violet.
- The game requires game3d `^2.7.0`.
- Swallowed walkers let go of their carriers as vehicles do; the hole's
  physics is unchanged.
- The small things and the people have draw distances (`far`), the ground's
  pieces are drawn one batch a kind, and movers waiting out of sight are
  parked far below the city, for the bigger map's frame time.
- Low quality stops whole walking ways until its budget of walkers is left,
  their people standing spread along them, off the roads.

### Fixed

- A fine striping across the flat sand and lawns on Medium and High: the
  screen-space contact shadows are off on every quality level.
- Popups had no visible backdrop (mobile-ui converts a theme colour with an
  alpha twice in an installed app, PLUGIN_ROADMAP M-06), sat about 50 dp
  below the middle of the screen (M-01), and brought the phone's bars back
  (M-08); drawing them in the screen fixes all three.

## [0.1.0] - 2026-12-02

### Added

- A 65-second demo video of the finished game, recorded on the Android
  emulator and attached to the v0.1.0 release.
- Milestone 1:
  - the hole steered with one finger;
  - things that fit tip over the rim and sink under Jolt physics, and things
    too big wobble beside it;
  - five sizes, with the colliders reshaped in place and the camera pulled
    back at each;
  - Sunset Square, 160 things as stand-in shapes, from its level file;
  - a 90-second round with score, combo and size bar.
- The rules (tiers, fit check, combo, score, stars, level loading) as plain
  PHP with Pest tests.
- `composer ci`: validate, audit, Pint, PHPStan at level max, Rector and
  Pest.
- Milestone 2, phase A (the app shell):
  - Splash: night from the first frame the app draws, the GULP ZONE wordmark
    dropping in (run by the engine) while the city loads, then a fade to Home;
  - Home: the city circling behind the menu, coins and level, a mode picker
    (Levels, Timed, Battle, Solo; the choice is saved), Play, Skins and
    Settings; Play fades into the round;
  - Settings: sound, music and haptics switches and the quality, saved on the
    phone and applied at once;
  - the theme (palette, spacing, Baloo 2 and Inter) and the ui components;
  - a sound and a buzz on every tap, each with its own switch;
  - the profile (coins, XP, skins, settings, mode, stars) and the
    progression rules (coins, XP levels, unlocks) with Pest tests.
- Milestone 2, phase S:
  - optional online sync, off by default: a `SyncDriver` interface, the
    local driver the game uses, and an HTTP driver with its offline queue
    shipped commented out; docs/ONLINE.md has a sample server, the payload,
    hosting, the steps to switch it on and the privacy duties;
  - the profile stored in its own tables: `profiles` (with a `version` for
    sync), `level_results` (best stars and best score) and `skin_unlocks`,
    with factories for tests;
  - `config/gulpzone.php` renamed `config/gulp.php`, and the env prefix
    `GULPZONE_` renamed `GULP_`;
  - Laravel Boost for AI coding agents: `boost.json`, generated `AGENTS.md`
    and `CLAUDE.md`, and this repo's rules in `.ai/guidelines/`;
  - stricter checks: PHPStan's strict and deprecation rules, architecture
    tests and 100% type coverage in `composer ci`.
- Milestone 2, phase B (the round):
  - game3d 2.3.0: the hole's opening is a cut-out in the ground, with a shaft
    drawn inside out under it and a glowing rim, so things are seen sinking;
  - Play takes over Home's running city with no reload: the orbit stops and
    the camera flies down to the hole, then the hole wakes and the clock
    starts;
  - two modes: Timed (90 seconds, counting down) and Solo (the clock counts
    up to 3:00; clearing the block ends the round and earns 100 points for
    each second left), as plain PHP rules (`ModeRules`, `Modes`);
  - the HUD: the clock (amber and pulsing in a countdown's last 10 seconds),
    the score with the points won and a combo that pops at each step, the
    size bar, and what is left in Solo, with the moving parts bound to the
    engine's live values;
  - Pause, a modal over the frozen world: resume, restart or Home (also on
    the phone's back and when the app goes to the background);
  - Results: stars landing with a sound, the score and coins counting up,
    the XP bar filling with a level-up, a new skin revealed, the best score,
    Play again (the city put back with `scene.reset` under night) and Home;
  - a round's award and best score banked in one save
    (`ProfileRepository::bankRound()`, with its commented sync example), and
    best results kept per mode (`level_results.mode`).
- Milestone 2, phase C (Levels):
  - five levels on a path, each a district of its own laid out from the
    existing kinds (lines, rings and grids in its level file) with its own
    map and time limit, and one goal: reach a size before the clock runs out
    (Cone Corner and Park Ring size 2, Hydrant Lanes 3, Old Town Square 4,
    Sunset Square 5); the time limits are a first pass from autoplay runs;
  - stars for the seconds left when the size is reached, a fail when the
    clock runs out first, and the goal and its progress on the HUD;
  - the level select: a winding path of numbered levels, locked, open,
    cleared or next up with their best stars, and a goal card before each;
    each level opens once the one before has a star;
  - a district loads as a world of its own under night; Sunset Square keeps
    the menus' running city;
  - Results after a level: the goal's outcome, the next level unlocking, and
    Next level, Retry and Levels;
  - goals of two more kinds (eat a share of the block, eat a landmark) in
    the rules and the level files, tested but used by no level yet;
  - tests on every level file: contents and totals as designed, everything
    inside the map and clear of everything else, a clear start, and enough
    smaller things to reach the size the goal needs.
- Milestone 2, phase ART (the city's models):
  - every kind of thing in the five districts drawn with a low-poly model:
    Kenney kit pieces (Car Kit, Mini Characters, City Kit Commercial and
    Suburban, Retro Urban, Fantasy Town and Nature kits) and a KayKit hydrant,
    all CC0, recoloured to the game's palette, plus our own bollard, bin,
    mailbox, scooter, food cart, bus shelter, bus, clock tower and fountain
    centre; credited file by file in CREDITS.md;
  - `PropModels` maps each kind to its model files (variants given out in
    turn), the size it is scaled to, its paints (cars, vans, people, shops,
    the bus) and its body, all from the files' measured facts; trees, lamps
    and the fountain keep compound bodies, people a slim pill as before, and
    chunky pieces (cones, hydrants, planters, lamps, trees) a body slimmer
    than drawn, so nothing wedges in the shaft and things fall as they did;
  - cars and vans draw a lighter version from 24 m (`gulp.models.lod_distance`);
  - ready for a city that moves later, though everything stands still for
    now: people keep their rig with idle, walk, sprint and fall clips, and
    cars, vans and the bus their four wheels as nodes for game3d's `rig`;
  - two cones and one person in Sunset Square moved 15 to 36 cm so the
    models keep a hand's breadth between them.

- Milestone 2, phase P (falls that look real, and the hidden hole), on
  game3d 2.4.0:
  - the hole's mask now covers its whole sloping lip, and our own funnel
    model (made in Blender: an inside-out cone, violet at the rim to
    violet-black in the throat, in vertex colours) shows the slope, so
    nothing on the lip looks sunk in the pavement; it grows with every size
    and with the growth tween, and the lip is now a share of the radius;
  - the mouth takes in the whole lip, and what it takes lets go of its grip
    and is drawn in by the hole's `pull`, so a lamp knocked flat tips in end
    first; one lying centred across the opening rests on the rim until the
    hole moves along it;
  - the hole under or behind a shop, the bus or the clock tower: a second
    mask cuts them where they would hide it, and while one covers it a ring
    and a heading arrow (labels turning with the hole) show and the camera
    tips up;
  - the hole turns to face where it goes, and a round now turns the stick on
    with all its settings (speed, grip, reach, turn and the map's bounds);
  - a fall lab (`GULP_LEVEL=lab-falls`): lamps lying flat, trees and a shop,
    for seeing falls on a phone; level files can tip a thing over (`at`
    [x, z, yaw, tilt]).
- Milestone 2, phase L (a living city), on game3d 2.4.0:
  - people walk loops on the pavements and round the fountains, playing
    their walk clip, and cars and vans drive there-and-back lanes (traffic
    keeps left) with their wheels rolling; the bus waits at its stop;
  - routes live in each level file (`routes`: a `loop`, a `ring` or a
    `shuttle`, with its movers and speed), and tests keep every route clear
    of what stands in the city, of the other routes, of the map's edge and
    of the hole's start, with its movers spaced so they never touch;
  - all of it runs in the engine: a sensor at each corner turns what
    reaches it on to the next; the mouth turns a walker or a car it can
    swallow dynamic mid-move (a person plays its fall), and one too big
    wobbles and keeps going;
  - the fountains run (a particle spray that goes down the hole with them);
  - at most 30 walkers a city (24 in Sunset Square), and low quality keeps
    12 walking;
  - a life lab (`GULP_LEVEL=lab-life`) for seeing a walker and a car
    swallowed mid-move on a phone.
- Milestone 2, phase E (the restyle and Skins), on game3d 2.5.0:
  - every screen in one chunky style: Lilita One for buttons, ribbons and
    banners, Baloo 2 for numbers, Inter for labels; buttons with a lip, a
    face lit from the top and a gloss band, squashing as they are pressed;
    framed popups with a ribbon and a close button; capsules for coins and
    the player's level; badges; a night gradient with our own faint
    pattern behind the menus, and our own sunburst behind Results' stars;
  - Home: the player's level with the way to the next, coins and Settings
    across the top; Levels and Skins down the side (Skins badged when the
    coins buy a skin); the mode picker and a pulsing PLAY that says what it
    starts;
  - Level select: cleared levels in violet with their stars, the next one
    amber in a breathing ring with the player's skin over it, locked ones
    dark with a padlock, a dashed track ahead, and PLAY LEVEL N;
  - the HUD: Pause top left, the clock in the middle (alert red in the last
    seconds), the score top right with the points won floating up, a
    violet size bar with its size cap, the combo, and banners on a strip;
  - Pause: quick switches for sound, music and haptics, then Resume,
    Restart and Home (or Levels);
  - Results in reward order: the title on a ribbon (amber for a win), the
    stars, the goal, the score, the coins, the XP card, then the buttons;
  - Settings: a row a switch, each with its state, the quality, and the
    version;
  - Skins: the four skins as pictures (our own art), each tile tinted by
    rarity (common, rare, legendary) and showing whether it is worn, owned,
    its price in coins or the level that unlocks it; one button that wears
    it, buys it (`ProfileRepository::buySkin()`, then worn at once, NEW
    SKIN!) or says what it still needs. Coins only: nothing is sold;
  - the hole wears the skin in the world: the rim ring's colour and glow
    (pulsing at the skin's own pace), the funnel's tint and the shaft's
    colour (`HoleRig::wear()`), on Home, the level select, Skins and in
    every round;
  - a tap sound and a haptic on every button, in the safe area on every
    screen.

- The final review: a CI workflow on GitHub Actions (Pint, and PHPStan and
  Pest on the game rules, with the paid plugin taken out), Dependabot for
  the workflow's actions, issue and pull request templates, the Contributor
  Covenant 2.1 as the code of conduct, and README pictures from the
  emulator (`docs/media`, with the social preview drawn by
  `art/social-preview.swift`).

- Music: one CC0 loop (Loop Town by Fupi, from OpenGameArt) through game3d's
  music player, on the menus and in every round. The Music switch starts and
  stops it; a round plays it quieter (`gulp.music.volume`) and dips it as the
  hole grows a size (`mix` `duck`).

### Changed

- game3d `^2.5.1`: wheels roll however a vehicle moves (PLUGIN_ROADMAP
  G-23), so the held vehicles no longer carry a spin velocity, and a file
  with an all-zero accessor keeps its clips (G-25), so the people's model
  files are glTF Transform's own output again, without the written-in zeros.
- Results writes the score and coins with thousands separators (16,750), as
  the other screens do; each comma shows once the count-up reaches it.
- LICENSE is the plain MIT text; the note on assets and the plugin moved to
  the README.
- game3d `^2.5`: the hole's arrow and rim outline are drawn over every
  model (`onTop`), so a shop in front of the hole no longer hides them
  (PLUGIN_ROADMAP G-21). The window that cuts big things away over the hole
  stays: it shows the hole itself and what is falling in.
- The hole's funnel model is a grey gradient, tinted by the skin worn.
- Results' XP bar fills in violet; amber is kept for coins, stars and the
  one button to press.
- The people's model files carry real zeros where glTF Transform had left
  an accessor with no data behind it: the engine dropped every animation
  in a file with one (PLUGIN_ROADMAP G-25).
- Each district's layout makes room for its movers: Sunset Square's
  pavement furniture stands back from the kerb, Hydrant Lanes' cones and
  lamps moved off the lanes, and some parked cars now drive.

- Home's mode picker offers Levels, Timed and Solo; Battle waits for
  version 2.
- The shops' striped awnings are solid, one palette colour a shop (teal,
  violet, amber).
- Sunset Square, the last level: size 5 within 4:40 (was 4:10), two stars
  with 0:45 to spare and three with 1:40. Autoplay cleared it with 0:22 to
  spare on the old clock (228 seconds).
- Progression retuned (values in `config/gulp.php`): a round's XP is
  200 + 10 per percent of the block eaten + 100 per star, its coins
  50 + 2 per percent + 25 per star, and level n to n + 1 takes
  300 + 30·n^1.5 XP. Alien Maw unlocks at player level 12; Monster Mouth
  (500 coins) and Star Vortex (4,000 coins) are bought with coins
  (`ProfileRepository::buySkin()`, for the Skins screen).
- Each level file draws its own ground (roads, paths, plazas, lawns and road
  dashes); Sunset Square's is the same as before, and a few of its things
  that stood inside others were moved apart.

- Home's Play no longer drops night over the city: the round opens over it.
- The round's world is HomeScene's for every screen; the hole's control is
  off until a round turns it on.

### Removed

- The Laravel skeleton's user, password-reset, session, cache and jobs
  tables, the User model and factory, the web and console routes, and the
  auth, mail and services config; Gulp Zone has no accounts or web pages.
