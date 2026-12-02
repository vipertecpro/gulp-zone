# Contributing

Thanks for helping. Issues and pull requests are welcome; every change is
checked against the rules below. Everyone taking part follows the
[code of conduct](CODE_OF_CONDUCT.md).

## Before you start

You need a game3d licence to install and run the game (see the README). The
rules in `app/Game` are plain PHP, so you can work on them and their tests
without the plugin: that is what GitHub Actions checks on every pull request
(Pint, PHPStan with `phpstan.game.neon`, and Pest on `tests/Unit/Game`).

## Working on the game and the plugin together

If you also have a checkout of the plugin, point the game at it without
touching `composer.json`. Copy `composer.json` to `composer.dev.json`, replace
its `repositories` with a path repository to your checkout, and then run:

```bash
COMPOSER=composer.dev.json composer update
```

`composer.dev.json` and its lock file are ignored by git.

## Rules

- PHP 8.5. Every file has `declare(strict_types=1)`, and types are given on
  every property, parameter and return.
- Classes are `final` and value objects `readonly`. Kinds and tiers are
  enums or value objects. Tuning lives in `config/gulp.php` and the
  level files, never as numbers in the code.
- The game rules stay free of plugin calls, so they can be tested alone.
- Docblocks say why, and give array shapes. No comments that repeat the
  code.
- Each new model, texture, sound or font gets its CREDITS.md row in the same
  commit. Only CC0, CC-BY or your own work is accepted.
- `composer ci` passes before a pull request: Pint, PHPStan at level max
  with the strict and deprecation rules and no baseline, Rector, Pest (with
  its architecture tests) and type coverage at 100%.
- The profile is read and written only through `ProfileRepository`. A new
  function that awards stars or unlocks skins keeps the commented
  "Production" block the others have (see docs/ONLINE.md). No secret or
  token ever goes in `.env`, config or the app bundle.
- Commits follow [Conventional Commits](https://www.conventionalcommits.org).
  CHANGELOG.md follows Keep a Changelog.
