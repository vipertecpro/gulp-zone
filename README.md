<p align="center">
  <img src="docs/media/logo.png" width="440" alt="Gulp Zone logo: a traffic cone sinking into a glowing violet hole, beside the words GULP ZONE">
</p>

# Gulp Zone

[![CI](https://github.com/vipertecpro/gulp-zone/actions/workflows/ci.yml/badge.svg)](https://github.com/vipertecpro/gulp-zone/actions/workflows/ci.yml)
[![Licence: MIT](https://img.shields.io/badge/licence-MIT-green)](LICENSE)
[![PHP 8.5](https://img.shields.io/badge/php-8.5-777bb4)](https://www.php.net)
[![Laravel 13](https://img.shields.io/badge/laravel-13-f9322c)](https://laravel.com)

**A 3D hole game for Android, written in PHP: swallow a city, from cones and people up to the clock tower.**

<p align="center">
  <img src="docs/media/hero.gif" width="300" alt="A round of Gulp Zone on a phone: the hole swallows people and cones on a ×2 combo, its outline shows through a lamp post, and the lamp topples in">
</p>

<p align="center"><sub>The animation and the screenshots below are from a OnePlus phone, in full screen; in the animation the game's demo mode steers the hole.</sub></p>

**Demo video:** [65 seconds of the finished game](https://github.com/vipertecpro/gulp-zone/releases/download/v0.1.0/gulp-zone-demo-emulator-720p.mp4) at real speed, recorded on the Android emulator, from the [v0.1.0 release](https://github.com/vipertecpro/gulp-zone/releases/tag/v0.1.0).

<table>
  <tr>
    <td align="center"><img src="docs/media/home.webp" width="180" alt="Home: the 96 m city with its ring of roads circling behind the menu, the mode picker and Play"><br><sub>Home</sub></td>
    <td align="center"><img src="docs/media/levels.webp" width="180" alt="Level select: five levels on a path that ends in a trophy, and the next one up"><br><sub>Level select</sub></td>
    <td align="center"><img src="docs/media/round.webp" width="180" alt="A round: the clock, the score, the size bar and the hole on the pedestrian street, people walking through"><br><sub>A round</sub></td>
    <td align="center"><img src="docs/media/pause.webp" width="180" alt="Pause: sound, music and haptics, then Resume, Restart and Home"><br><sub>Pause</sub></td>
  </tr>
  <tr>
    <td align="center"><img src="docs/media/results.webp" width="180" alt="Results: the stars, the score, the coins earned and the XP bar"><br><sub>Results</sub></td>
    <td align="center"><img src="docs/media/skins.webp" width="180" alt="Skins: four hole skins, bought with coins earned in play"><br><sub>Skins</sub></td>
    <td align="center"><img src="docs/media/settings.webp" width="180" alt="Settings: sound, music, haptics and graphics quality"><br><sub>Settings</sub></td>
    <td></td>
  </tr>
</table>

You are a hole in the streets of Sunset Square. Swallow cones and people
first, then lamps, trees and cars, and finally the shops and the clock tower,
growing through five sizes as you go. It's built with Laravel, NativePHP
Mobile and the game3d plugin, to show what a PHP developer can make with
them.

## Needs the paid game3d plugin

Gulp Zone runs on **game3d**, my 3D engine plugin for NativePHP Mobile. It's
a paid product: **[get it at vipertecpro.com/products/game3d-engine](https://vipertecpro.com/products/game3d-engine)**.

- This repository's code is free to use, change and ship under the MIT
  licence.
- The game can't be installed, built or run without a game3d licence:
  `composer install` fetches the plugin from a private registry that needs
  your licence key. The plugin is not in this repository.
- The game rules in `app/Game` are plain PHP and need no plugin. Their
  tests run anywhere, GitHub Actions included.

## What's in it

- **Play:** steer the hole with one finger. Things that fit tip over the
  rim, slide down the funnel and drop out of sight; things too big wobble
  beside it. Long things, like a lamp knocked flat, go in end first. The
  hole grows through five sizes, from people up to buildings.
- **A living city:** people walk through on the pavements and cross on the
  zebras, cars, vans, the bus and ridden scooters drive through both ways
  and wait at the signals, the fountains run, and the hole can take a walker or a car
  mid-move. Nobody goes round in circles: everyone comes in from off the
  map and leaves off it. The models are CC0 kit pieces recoloured to the game's palette,
  plus our own made in Blender.
- **Modes:** Levels (five districts, each with a size to reach before the
  clock runs out, up to three stars, each opening once the one before is
  cleared), Timed (90 seconds) and Solo (clear the block, the clock counting
  up to 3:00).
- **Screens:** Home over the circling city, Level select, the HUD, Pause,
  Results with count-ups and the XP bar, a coins-only Skins screen (four
  hole skins; nothing is sold for money) and Settings (sound, music,
  haptics, graphics quality).
- **Sound:** a tap sound and a haptic on every button, a chime per star, and
  one music loop through game3d's music player: full on the menus, quieter
  in a round and dipping as the hole grows. Each has its own switch.
- **Saved on the phone:** coins, XP, stars, best scores, skins and settings
  in SQLite. Nothing leaves the phone. An optional server sync is written
  and shipped commented out ([docs/ONLINE.md](docs/ONLINE.md)).

Battle, against three computer-controlled holes, waits for version 2.

## Requirements

- macOS, Linux or Windows with PHP 8.5, Composer and the Android SDK, as
  NativePHP Mobile needs.
- An Android phone with 64-bit Arm and OpenGL ES 3.0 (Android 13 or newer,
  the NativePHP default), or the Android emulator for checking that things
  work. There is no iOS build.
- A game3d licence and its access key.

## Quick start

1. Buy game3d, then open **My plugins** on your vipertecpro.com dashboard. It
   shows your access key and the two `composer config` commands that add the
   private repository and store the key. Run both in this folder.
2. Install the game and register the plugins:

   ```bash
   composer install
   cp .env.example .env && php artisan key:generate
   php artisan native:install android
   php artisan vendor:publish --tag=nativephp-plugins-provider
   php artisan native:plugin:register nativephp/mobile-ui
   php artisan native:plugin:register vipertecpro/game3d
   php artisan game3d:doctor
   ```

3. Run it on a phone or the emulator, as the next section shows.

Without a licence, `composer install` stops when it asks composer.vipertecpro.com
for game3d.

## Android build steps

- **Run it** on a phone plugged in with USB debugging on, or on a running
  emulator (`adb devices` lists their ids):

  ```bash
  php artisan native:run android              # asks which device
  php artisan native:run android <device-id>
  ```

  The first build takes a while; later ones take a minute or two.
- **Watch the city:** set `GULP_AUTOPLAY=true` in `.env` and the hole plays
  itself. `.env.example` explains every `GULP_` setting.
- **Check the engine:** `php artisan game3d:doctor`, and
  `adb logcat -s game3d` for the engine's log.
- **A release build for Google Play:** see
  [Going to production](#going-to-production--connecting-a-server).

## How it is put together

```text
app/Game/              the rules in plain PHP: tiers, fit, combo, score, stars, modes, levels, progression
app/Scenes/            the game3d scenes: the city, its models (PropModels), its life, the hole's physics rig
app/NativeComponents/  the screens: Splash, Home (with Settings), LevelSelect, Play (with Pause), Results, Skins
app/Ui/                the chunky style: theme tokens, the wordmark, count-up motion, the XP bar's pips
app/Services/          the profile (ProfileRepository), feedback, settings
app/Sync/              optional online sync, off by default (docs/ONLINE.md)
config/gulp.php        tuning and switches (env prefix GULP_)
database/migrations/   the profile, level results and skin unlocks, in SQLite on the phone
resources/levels/      each city as JSON: its size, the hole's tiers, every thing in it, its routes (lab-*: test blocks)
resources/game3d/city/ the city's models (GLB, meshopt), credited file by file in CREDITS.md
resources/game3d/music/ the music loop (OGG), played by game3d's music player
resources/views/       the screens' Blade views and the ui components
tests/                 Pest: the rules, the screens, the scene, the profile, the arch rules
docs/                  the online sync guide, the build plan, the asset licences, README media
```

## How it uses game3d

- **The fall runs in the engine.** The ground and each thing are Jolt bodies.
  The hole carries a ring flush with the ground and a shaft below it.
  - A sensor over the opening moves anything that fits onto a layer that
    passes through the ground but rests on the ring. With nothing under its
    middle, it tips over the rim under its own weight.
  - A second sensor just below ground keeps it falling.
  - A third, at the bottom of the shaft, reports it to PHP, which scores it.
- **Growing** reshapes those bodies in place (`setBody()`), so nothing
  halfway in loses its support.
- **Steering** is `control` on a drag channel. Following kinematic bodies
  keep the colliders and sensors on the hole with no lag.
- **The opening is a cut-out** (`mask`) as wide as its sloping lip. The
  ground's pieces are masked by it (`maskedBy`), so they are not drawn over
  the lip, and our own funnel model shows the slope down to a cylinder drawn
  inside out (`insideOut`) as the shaft. What slides in is seen going down.
  The funnel, the shaft and the rim's glow are held by the hole, so one scale
  tween grows them all.
- **Long things go in end first.** The hole's body carries a `pull` (game3d
  2.4) that draws what the mouth has taken toward the middle and down, so a
  lamp knocked flat with one end over the lip slides in and tips. One lying
  centred across the opening stays on the rim until the hole moves along it.
- **The hole stays in sight under a building.** A second mask held by the
  hole cuts the shops, the bus and the clock tower where they would hide it,
  a sensor along the camera's line tells PHP (`emit`) what covers it, and
  then a ring and a heading arrow (labels that turn with the hole, game3d
  2.4) show and the camera tips up.
- **The city moves in the engine.** People and traffic go round loops from
  each level file: a sensor at each corner tweens what reaches it on to the
  next and turns it, people play their walk clip and the vehicles' wheels
  roll (`rig`). Their bodies are kinematic and follow them; the mouth turns
  one it can swallow dynamic (`setBody` `motion`, game3d 2.4), so it falls
  in mid-move. The fountains spray (a particle effect).
- **The camera** is an orbit camera on the hole, eased back and up at each
  size. Home's orbit and the round's are the same world: Play stops the spin
  and flies the camera down (`transition`), so the city never reloads.
- **The HUD moves without PHP.** Pops, the combo's fade, the clock's pulse
  and Results' count-ups and XP fill are bound to the engine's live values
  (`Live`, tween progress), and `pause` holds the world and the clock.

These need game3d 2.7.0 or newer. [PLUGIN_ROADMAP.md](PLUGIN_ROADMAP.md)
lists every plugin change this game has needed and the release that brought
it: building it drove eight releases, 2.2.0 to 2.7.0.

## 3D models and maps

Every model this game ships is free to use, commercially too. Each one is
credited in [CREDITS.md](CREDITS.md), file by file, in the same commit that
adds it.

The city's things are our own art made from CC0 kits: low-poly pieces from
Kenney and KayKit, recoloured to the game's palette (one shared 64 px palette
texture, so each model takes only a few draws), some combined with parts
made for this game, and the rest modelled for it in Blender. They live in
`resources/game3d/city/`, compressed with meshopt (about 0.5 MB for all 31
files), and `App\Scenes\PropModels` maps each kind of thing to its files, the
size it is scaled to, its paints and its body, all measured from the files
(`php artisan game3d:facts`). The ground is still drawn from simple shapes in
code.

| Asset (resources/game3d/city/) | Author | Source | Licence | Changes |
|---|---|---|---|---|
| cone.glb (Car Kit: cone) | Kenney | [kenney.nl](https://kenney.nl/assets/car-kit) | [CC0 1.0](docs/licences/kenney-car-kit.txt) | recoloured to the game's palette |
| car-sedan.glb, car-sedan-lod.glb (Car Kit: sedan) | Kenney | [kenney.nl](https://kenney.nl/assets/car-kit) | [CC0 1.0](docs/licences/kenney-car-kit.txt) | recoloured to the game's palette, paintable body, wheel nodes, lighter version |
| car-suv.glb, car-suv-lod.glb (Car Kit: suv) | Kenney | [kenney.nl](https://kenney.nl/assets/car-kit) | [CC0 1.0](docs/licences/kenney-car-kit.txt) | recoloured to the game's palette, paintable body, wheel nodes, lighter version |
| car-hatchback.glb, car-hatchback-lod.glb (Car Kit: hatchback-sports) | Kenney | [kenney.nl](https://kenney.nl/assets/car-kit) | [CC0 1.0](docs/licences/kenney-car-kit.txt) | recoloured to the game's palette, paintable body, wheel nodes, lighter version |
| van.glb, van-lod.glb (Car Kit: delivery) | Kenney | [kenney.nl](https://kenney.nl/assets/car-kit) | [CC0 1.0](docs/licences/kenney-car-kit.txt) | recoloured to the game's palette, paintable body, wheel nodes, lighter version |
| person-a.glb (Mini Characters: character-female-e) | Kenney | [kenney.nl](https://kenney.nl/assets/mini-characters) | [CC0 1.0](docs/licences/kenney-mini-characters.txt) | rigged with idle, walk, sprint and fall clips, standing arms down, recoloured to the game's palette, paintable top |
| person-b.glb (Mini Characters: character-male-a) | Kenney | [kenney.nl](https://kenney.nl/assets/mini-characters) | [CC0 1.0](docs/licences/kenney-mini-characters.txt) | rigged with idle, walk, sprint and fall clips, standing arms down, recoloured to the game's palette, paintable shirt |
| person-c.glb (Mini Characters: character-female-d) | Kenney | [kenney.nl](https://kenney.nl/assets/mini-characters) | [CC0 1.0](docs/licences/kenney-mini-characters.txt) | rigged with idle, walk, sprint and fall clips, standing arms down, recoloured to the game's palette, paintable suit |
| person-d.glb (Mini Characters: character-male-f) | Kenney | [kenney.nl](https://kenney.nl/assets/mini-characters) | [CC0 1.0](docs/licences/kenney-mini-characters.txt) | rigged with idle, walk, sprint and fall clips, standing arms down, recoloured to the game's palette, paintable jacket |
| planter.glb (City Kit Suburban: planter) | Kenney | [kenney.nl](https://kenney.nl/assets/city-kit-suburban) | [CC0 1.0](docs/licences/kenney-city-kit-suburban.txt) | recoloured to the game's palette |
| bench.glb (Retro Urban Kit: detail-bench) | Kenney | [kenney.nl](https://kenney.nl/assets/retro-urban-kit) | [CC0 1.0](docs/licences/kenney-retro-urban-kit.txt) | textures replaced by palette colours |
| lamp.glb (Fantasy Town Kit: lantern) | Kenney | [kenney.nl](https://kenney.nl/assets/fantasy-town-kit) | [CC0 1.0](docs/licences/kenney-fantasy-town-kit.txt) | recoloured to the game's palette, glowing glass |
| tree-oak.glb (Nature Kit: tree_oak) | Kenney | [kenney.nl](https://kenney.nl/assets/nature-kit) | [CC0 1.0](docs/licences/kenney-nature-kit.txt) | recoloured to the game's palette |
| tree-round.glb (Nature Kit: tree_default) | Kenney | [kenney.nl](https://kenney.nl/assets/nature-kit) | [CC0 1.0](docs/licences/kenney-nature-kit.txt) | recoloured to the game's palette |
| shop-a.glb (City Kit Commercial: building-a) | Kenney | [kenney.nl](https://kenney.nl/assets/city-kit-commercial) | [CC0 1.0](docs/licences/kenney-city-kit-commercial.txt) | recoloured to the game's palette, paintable walls, our own solid awning |
| shop-c.glb (City Kit Commercial: building-c) | Kenney | [kenney.nl](https://kenney.nl/assets/city-kit-commercial) | [CC0 1.0](docs/licences/kenney-city-kit-commercial.txt) | recoloured to the game's palette, paintable walls, our own solid awning |
| shop-e.glb (City Kit Commercial: building-e) | Kenney | [kenney.nl](https://kenney.nl/assets/city-kit-commercial) | [CC0 1.0](docs/licences/kenney-city-kit-commercial.txt) | recoloured to the game's palette, paintable walls, our own solid awning |
| hydrant.glb (City Builder Bits: firehydrant) | Kay Lousberg (KayKit) | [GitHub](https://github.com/KayKit-Game-Assets/KayKit-City-Builder-Bits-1.0) | [CC0 1.0](docs/licences/kaykit-city-builder-bits.txt) | recoloured to the game's palette |
| fountain.glb (Fantasy Town Kit: fountain-round-detail, with our own centre) | Kenney; Gulp Zone | [kenney.nl](https://kenney.nl/assets/fantasy-town-kit) | [CC0 1.0](docs/licences/kenney-fantasy-town-kit.txt); our part MIT | basin recoloured; column, bowl and water our own |
| bus.glb (our own, with Car Kit wheels) | Gulp Zone; Kenney | this repository; [kenney.nl](https://kenney.nl/assets/car-kit) | MIT; [CC0 1.0](docs/licences/kenney-car-kit.txt) | our own model, recoloured Kenney wheels as wheel nodes |
| bollard.glb, bin.glb, mailbox.glb, scooter.glb | Gulp Zone | this repository | MIT | our own, made in Blender |
| food-cart.glb, bus-shelter.glb, clock-tower.glb | Gulp Zone | this repository | MIT | our own, made in Blender |
| hole/funnel.glb (the hole's funnel) | Gulp Zone | this repository | MIT | our own, made in Blender: an inside-out cone with a grey-to-black gradient that each skin tints |

The screens' art, fonts, sounds and music:

| Asset | Author | Source | Licence | Changes |
|---|---|---|---|---|
| public/img/pattern.webp, sunburst.webp and skins/*.webp (the menus' pattern, Results' sunburst, the skin pictures) | Gulp Zone | this repository ([art/ui-art.swift](art/ui-art.swift)) | MIT | our own, drawn from code with CoreGraphics |
| docs/media (the pictures in this README, and the social preview) | Gulp Zone | this repository ([art/social-preview.swift](art/social-preview.swift)) | MIT | captures of the game on the Android emulator; the preview drawn from code |
| Lilita One (buttons, ribbons, banners) | Juan Montoreano | [Google Fonts](https://fonts.google.com/specimen/Lilita+One) | [SIL OFL 1.1](resources/fonts/LilitaOne-OFL.txt) | none |
| Baloo 2 (titles and numbers) | The Baloo 2 Project Authors (Ek Type) | [Google Fonts](https://fonts.google.com/specimen/Baloo+2) | [SIL OFL 1.1](resources/fonts/Baloo2-OFL.txt) | none |
| Inter (text, and the hole's ring and arrow labels) | The Inter Project Authors | [Google Fonts](https://fonts.google.com/specimen/Inter) | [SIL OFL 1.1](resources/fonts/Inter-OFL.txt) | none |
| Interface Sounds (tap, confirm, unlock, star) | Kenney | [kenney.nl](https://kenney.nl/assets/interface-sounds) | [CC0 1.0](docs/licences/kenney-interface-sounds.txt) | none |
| Loop Town (the music, resources/game3d/music/loop-town.ogg) | Fupi | [OpenGameArt](https://opengameart.org/content/loop-town) | [CC0 1.0](docs/licences/opengameart-loop-town.txt) | none to the sound; licence and source written into its tags |

Building your own game? Free sources to start from:

| Source | What | Licence |
|---|---|---|
| [Kenney](https://kenney.nl) | low-poly city kits, cars, characters | CC0 |
| [KayKit City Builder Bits](https://kaylousberg.itch.io/city-builder-bits) | roads and street props (free tier) | CC0 |
| [Quaternius](https://quaternius.com) | city buildings, animation library | CC0 |
| [Poly Pizza](https://poly.pizza) | low-poly models | CC0 or CC-BY, check each |
| [The Base Mesh](https://thebasemesh.com) | everyday objects | CC0 |
| [Poly Haven](https://polyhaven.com) and [ambientCG](https://ambientcg.com) | textures, skies, props | CC0 |
| [OpenStreetMap](https://www.openstreetmap.org) with [OSM2World](https://github.com/tordanik/OSM2World) | real city layouts | ODbL: credit "© OpenStreetMap contributors" |

Read the licence file inside every download, not just the web page. A CC-BY
model needs its credit: the model, the author, the source and the licence.
Free tools to prepare models: [Blender](https://www.blender.org),
[glTF Transform](https://gltf-transform.dev),
[gltfpack](https://github.com/zeux/meshoptimizer) and
[KTX-Software](https://github.com/KhronosGroup/KTX-Software).

## Going to production / connecting a server

The game is a free, offline Android app: everything the player earns stays in
the phone's SQLite database, and nothing is sent anywhere. To build your own
release for Google Play:

1. Set `NATIVEPHP_APP_ID` to your own reverse-domain id in `.env`, keep
   `NATIVEPHP_APP_VERSION=DEBUG` while developing, and run
   `php artisan native:release patch` (or `minor`, `major`) to set a real
   version when you cut a release.
2. Make a signing key once with `php artisan native:credentials android`. It
   lands under `nativephp/` and its passwords in `.env`; neither reaches git
   or the app bundle (`cleanup_env_keys`).
3. Build the Play Store bundle with
   `php artisan native:package android --build-type=bundle`, which also raises
   the build number. Test that release build on a real phone first. Release
   builds run R8 (shrink, strip unused resources, obfuscate; `build` in
   `config/nativephp.php`), and the plugins' Android classes are kept by the
   rules NativePHP writes on every build. The obfuscation and line-number
   options reach `nativephp/android/app/proguard-rules.pro` only on the
   Android project's first build, so after changing them write it afresh
   with `php artisan native:install android`.
   - Judge start-up speed on a release-style build, not a debug one: a
     `DEBUG` version re-extracts the app and reruns its setup on every launch,
     about 3 seconds slower. `NATIVEPHP_APP_VERSION=0.1.0 php artisan
     native:run android --build=profileable` installs one over USB.
4. The bundle leaves out the Mac's files (`cleanup_exclude_files` in
   `config/nativephp.php`): agent files, docs, `composer.dev.*`, test and
   code-check configs. Check it with
   `unzip -Z1 nativephp/android/app/src/main/assets/laravel_bundle.zip`.

To keep players' progress on a server of your own, turn on the optional sync.
The phone side is written and shipped commented out; [docs/ONLINE.md](docs/ONLINE.md)
has a sample Laravel server (routes, controllers, migrations, Sanctum tokens),
the JSON payload, where to host it, the steps to switch it on, and the privacy
duties that come with it. In short:

1. run the sample server over HTTPS;
2. install NativePHP's secure storage plugin, which keeps the player's token
   in the phone's keystore (never in `.env` or the bundle);
3. uncomment `app/Sync/HttpSyncDriver.php`, `app/Sync/SyncProfile.php` and the
   `http` line in `app/Providers/SyncServiceProvider.php`;
4. set `GULP_SYNC_DRIVER=http` and `GULP_API_URL` in `.env`;
5. add a privacy policy and deletion on request before any data leaves a phone.

## Building it with AI coding agents (Laravel Boost)

The repo is set up for [Laravel Boost](https://laravel.com/docs/boost), a dev
dependency. `boost.json` lists the agents (Claude Code and Codex) and the
packages whose guidelines they get. `AGENTS.md` and `CLAUDE.md` are generated
from:

- this repo's own rules in `.ai/guidelines/` (how the game is laid out, the
  profile and sync rules, the checks a change must pass);
- the guidelines Laravel, NativePHP Mobile and mobile-ui ship;
- the short guideline game3d ships, which points agents at its
  `game3d-development` skill, at `$scene->validate()` and at
  `php artisan game3d:doctor`.

Run `php artisan boost:install` after `composer install` to write the agent
skills (`.claude/skills`, `.agents/skills`; git-ignored, since they come from
the installed packages, game3d's included) and to refresh the two guideline
files. `.mcp.json` starts Boost's MCP server for agents that use it. Agents
still need a game3d licence to install and run the game, as people do. None
of these files reach the app bundle.

## Testing and quality

```bash
composer ci
```

This runs, in order: `composer validate`, `composer audit`, Pint (the Laravel
preset), PHPStan through Larastan at level max with the strict and deprecation
rule sets (no baseline, no ignores), Rector (dry run), Pest, and Pest's type
coverage at 100%. The Pest suite includes architecture tests: strict types in
every file, final classes in `app/`, no debug output, and game rules in
`app/Game` that make no framework or plugin calls. It needs the licensed
plugin installed, and passes before every push.

GitHub Actions can't install the paid plugin, so the
[CI workflow](.github/workflows/ci.yml) takes it out of `composer.json`,
installs the rest, and checks what doesn't need it: Pint over every file,
and PHPStan (level max, strict rules, `phpstan.game.neon`) and Pest on the
game rules in `app/Game` and their unit tests. The CI badge covers those
checks only; the full suite above runs locally.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report security problems as
[SECURITY.md](SECURITY.md) says, not in an issue. Changes are listed in
[CHANGELOG.md](CHANGELOG.md).

## Licence

The game's code is MIT ([LICENSE](LICENSE)).

- Models, maps, textures, sounds and fonts keep their own licences, listed
  file by file in [CREDITS.md](CREDITS.md) (CC0, SIL OFL 1.1, or MIT for our
  own).
- game3d, the plugin the game runs on, is a separate commercial product
  under its own licence, and is not part of this repository.

Why MIT for a game that needs a paid plugin? The plugin's private registry
is already the gate: without a licence `composer install` stops, so an open
licence on this code gives none of the plugin away. A source-available
licence would make the repo less useful as a showcase: the point is that
you can read it, copy its patterns (the hole's physics rig, the level
files, the profile and sync code) and use them in your own game.
