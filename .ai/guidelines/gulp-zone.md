# Gulp Zone

- Gulp Zone is a 3D hole game for Android: Laravel 13, PHP 8.5, NativePHP Mobile 4.9 with `nativephp/mobile-ui`, and the paid game3d plugin (`vipertecpro/game3d`). There is no iOS build and no web page.
- Screens are NativeComponents in `app/NativeComponents` with views in `resources/views/native`, routed in `routes/mobile.php`. Every 3D screen mounts `<native:game3d name="gulp">` with the same static world. Change a running world with batches (`Game3d::scene('gulp')->...->send()`), never by sending a different scene.
- `app/Game` holds the rules in plain PHP: no framework, NativePHP or game3d calls (an arch test checks it). Tuning lives in `config/gulp.php` (env prefix `GULP_`), read with `config()->float()`, `->integer()`, `->string()` and `->boolean()`. No magic numbers in code.
- The player's data is one profile in SQLite: `profiles` (coins, XP, the skin worn, the mode, the settings and a `version`), `level_results` and `skin_unlocks`. Read and write it through `App\Services\ProfileRepository`: every save raises `version` and hands the profile to the bound `App\Sync\SyncDriver`.
- Online sync is off. `LocalSyncDriver` is bound by default and `HttpSyncDriver` ships commented out (docs/ONLINE.md). A new function that awards stars or unlocks skins gets the same commented "Production" block the repository's functions have.
- Never put a secret or a player's token in `.env`, config or the app bundle: a token belongs in NativePHP SecureStorage. Never log profile data, and leave no `dd`, `dump` or `ray` behind.
- Code: `declare(strict_types=1)` in every PHP file, types on every property, parameter and return, `final` classes in `App`, enums in TitleCase, docblocks that say why and give array shapes. Commits follow Conventional Commits.
- Checks: `composer ci` runs validate, audit, Pint, PHPStan at level max with the strict and deprecation rules (no baseline, no ignores), Rector (dry run), Pest with the arch tests, and type coverage at 100%. Run `vendor/bin/rector`, then `vendor/bin/pint`, before the final check.
- Screens get feature tests with `Native\Mobile\Testing\Native::test()`, and every scene and batch returns `[]` from `$scene->validate()`. Models have factories for tests.
- Assets are free only (CC0 or CC-BY, or made for this game). Credit each one in CREDITS.md and the README in the same commit. Game files go in `resources/game3d/`.
- Gaps in the game3d plugin go in PLUGIN_ROADMAP.md with a workaround; the plugin is not changed from this repo.
- Build and run: `php artisan native:run android <serial> --no-interaction`. The app bundle never contains AGENTS.md, CLAUDE.md, `.ai`, `.agents`, `.claude`, `.codex`, boost.json, `.mcp.json`, `docs` or `composer.dev.*` (`cleanup_exclude_files` in config/nativephp.php).
