<?php

declare(strict_types=1);

use App\Game\PropKind;
use App\Scenes\Worlds;

/*
 * The life lab (resources/levels/lab-life.json): a test block, not a level
 * of the game, for seeing a walker and a car swallowed mid-move on a phone
 * (GULP_LEVEL=lab-life, then Timed with autoplay).
 */

it('builds the life lab whole: no command set aside', function (): void {
    expect(resolve(Worlds::class)->world('lab-life')->validate())->toBe([]);
});

it('starts with a hole that swallows walkers and cars alike, with both going round near it', function (): void {
    $level = resolve(Worlds::class)->level('lab-life');
    $first = $level->ladder->first();

    expect($level->ladder->fits($level->type(PropKind::Person)->size, $first))->toBeTrue()
        ->and($level->ladder->fits($level->type(PropKind::Car)->size, $first))->toBeTrue()
        ->and($level->ladder->fits($level->type(PropKind::Van)->size, $first))->toBeTrue()
        ->and($level->walkers())->toHaveCount(4)
        ->and($level->movers())->toHaveCount(7)
        ->and($level->placementsOf(PropKind::Fountain))->toHaveCount(1);
});
