<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

/*
| Feature tests boot the app (screens, scenes, the level from config, the
| profile in an in-memory database); unit tests cover the game rules and
| services that need nothing but plain PHP.
*/

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');

/**
 * The commands in a batch sent to the engine (a `Game3d.Commands` call's
 * params) or in a sequence's step: anything that holds `commands`.
 *
 * @param  array<mixed>  $holder
 * @return Collection<int, array<mixed>>
 */
function commands(array $holder): Collection
{
    $commands = $holder['commands'] ?? [];

    return collect(is_array($commands) ? array_values(array_filter($commands, is_array(...))) : []);
}

/**
 * Whether a batch held a command with these fields (and any others).
 *
 * @param  array<mixed>  $holder
 * @param  array<string, mixed>  $like
 */
function sent(array $holder, array $like): bool
{
    return commands($holder)->contains(fn (array $command): bool => array_all($like, fn ($value, $key): bool => array_key_exists($key, $command) && $command[$key] === $value));
}
