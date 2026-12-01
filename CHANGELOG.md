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
