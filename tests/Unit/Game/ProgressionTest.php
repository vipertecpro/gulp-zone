<?php

declare(strict_types=1);

use App\Game\Progression;

function progression(): Progression
{
    return new Progression(10, [0, 10, 25, 50], 100, 1.5, [3 => 'monster-mouth', 6 => 'alien-maw', 10 => 'star-vortex']);
}

it('pays a coin for every ten points, plus the bonus for the stars', function (): void {
    expect(progression()->coinsFor(4321, 0))->toBe(432)
        ->and(progression()->coinsFor(4321, 2))->toBe(457)
        ->and(progression()->coinsFor(4321, 3))->toBe(482)
        ->and(progression()->coinsFor(0, 1))->toBe(10);
});

it('keeps coins sane for odd input: no negative score, stars held to 0 to 3', function (): void {
    expect(progression()->coinsFor(-500, 0))->toBe(0)
        ->and(progression()->coinsFor(100, 7))->toBe(60)
        ->and(progression()->coinsFor(100, -1))->toBe(10);
});

it('takes 100 times n to the 1.5 XP to go from level n to the next', function (): void {
    expect(progression()->xpToNext(1))->toBe(100)
        ->and(progression()->xpToNext(2))->toBe(282)
        ->and(progression()->xpToNext(4))->toBe(800)
        ->and(progression()->xpAt(3))->toBe(382);
});

it('turns XP into a level and a share of the way to the next', function (): void {
    expect(progression()->level(0))->toBe(1)
        ->and(progression()->level(99))->toBe(1)
        ->and(progression()->level(100))->toBe(2)
        ->and(progression()->level(381))->toBe(2)
        ->and(progression()->level(382))->toBe(3)
        ->and(progression()->progress(0))->toBe(0.0)
        ->and(progression()->progress(50))->toBe(0.5)
        ->and(progression()->progress(100))->toBe(0.0);
});

it('unlocks the skins of every level passed in one jump, in order, and none twice', function (): void {
    expect(progression()->unlocksBetween(1, 2))->toBe([])
        ->and(progression()->unlocksBetween(2, 3))->toBe(['monster-mouth'])
        ->and(progression()->unlocksBetween(1, 10))->toBe(['monster-mouth', 'alien-maw', 'star-vortex'])
        ->and(progression()->unlocksBetween(3, 9))->toBe(['alien-maw']);
});

it('awards a round: coins, the score as XP, and what the level-up unlocked', function (): void {
    $award = progression()->award(300, 1000, 3);

    expect($award->coins)->toBe(150)
        ->and($award->xp)->toBe(1000)
        ->and($award->levelBefore)->toBe(2)
        ->and($award->levelAfter)->toBe(4)
        ->and($award->leveledUp())->toBeTrue()
        ->and($award->unlocks)->toBe(['monster-mouth']);
});

it('awards no level-up for a small round', function (): void {
    $award = progression()->award(0, 50, 0);

    expect($award->leveledUp())->toBeFalse()
        ->and($award->unlocks)->toBe([])
        ->and($award->coins)->toBe(5);
});
