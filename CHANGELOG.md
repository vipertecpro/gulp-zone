# Changelog

Every release of Gulp Zone, newest first. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the versions
follow [Semantic Versioning](https://semver.org).

## [Unreleased]

### Added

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

### Removed

- The Laravel skeleton's user, password-reset, session, cache and jobs
  tables, the User model and factory, the web and console routes, and the
  auth, mail and services config; Gulp Zone has no accounts or web pages.
