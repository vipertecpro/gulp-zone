<?php

declare(strict_types=1);

use App\Game\Progression;
use App\Game\Purchase;
use App\Game\Settings;
use App\Game\SkinStatus;

function progression(): Progression
{
    return new Progression(
        xp: ['base' => 200, 'per_percent' => 10, 'per_star' => 100],
        coins: ['base' => 50, 'per_percent' => 2, 'per_star' => 25],
        curve: ['base' => 300, 'scale' => 30, 'exponent' => 1.5],
        unlocks: [12 => 'alien-maw'],
        prices: ['monster-mouth' => 500, 'star-vortex' => 4000],
    );
}

it('gives XP for turning up, for each percent of the block eaten and for each star', function (): void {
    expect(progression()->xpFor(45, 2))->toBe(850)
        ->and(progression()->xpFor(11, 0))->toBe(310)
        ->and(progression()->xpFor(0, 0))->toBe(200)
        ->and(progression()->xpFor(100, 3))->toBe(1500);
});

it('pays coins the same way: about 190 for a good round', function (): void {
    expect(progression()->coinsFor(45, 2))->toBe(190)
        ->and(progression()->coinsFor(0, 0))->toBe(50)
        ->and(progression()->coinsFor(100, 3))->toBe(325);
});

it('keeps rewards sane for odd input: the share held to 0 to 100, stars to 0 to 3', function (): void {
    expect(progression()->coinsFor(-5, 9))->toBe(125)
        ->and(progression()->coinsFor(150, -1))->toBe(250)
        ->and(progression()->xpFor(-1, 7))->toBe(500);
});

it('takes 300 + 30·n^1.5 XP to go from level n to the next', function (): void {
    expect(progression()->xpToNext(1))->toBe(330)
        ->and(progression()->xpToNext(2))->toBe(384)
        ->and(progression()->xpToNext(4))->toBe(540)
        ->and(progression()->xpToNext(11))->toBe(1394)
        ->and(progression()->xpAt(3))->toBe(714);
});

it('takes about ten good rounds to level 12 and about 150 to level 40', function (): void {
    $good = progression()->xpFor(45, 2);

    expect(intdiv(progression()->xpAt(12), $good))->toBe(10)
        ->and((int) round(progression()->xpAt(40) / $good))->toBe(152);
});

it('turns XP into a level and a share of the way to the next', function (): void {
    expect(progression()->level(0))->toBe(1)
        ->and(progression()->level(329))->toBe(1)
        ->and(progression()->level(330))->toBe(2)
        ->and(progression()->level(713))->toBe(2)
        ->and(progression()->level(714))->toBe(3)
        ->and(progression()->progress(0))->toBe(0.0)
        ->and(progression()->progress(165))->toBe(0.5)
        ->and(progression()->progress(330))->toBe(0.0);
});

it('unlocks Alien Maw on reaching level 12, once, even in a jump past it', function (): void {
    expect(progression()->unlocksBetween(1, 11))->toBe([])
        ->and(progression()->unlocksBetween(11, 12))->toBe(['alien-maw'])
        ->and(progression()->unlocksBetween(3, 20))->toBe(['alien-maw'])
        ->and(progression()->unlocksBetween(12, 30))->toBe([]);
});

it('awards a round: coins and XP from the share and stars, and what the level-up unlocked', function (): void {
    $award = progression()->award(8000, 45, 2);

    expect($award->coins)->toBe(190)
        ->and($award->xp)->toBe(850)
        ->and($award->levelBefore)->toBe(11)
        ->and($award->levelAfter)->toBe(12)
        ->and($award->leveledUp())->toBeTrue()
        ->and($award->unlocks)->toBe(['alien-maw']);
});

it('awards no level-up for a small first round', function (): void {
    $award = progression()->award(0, 3, 0);

    expect($award->leveledUp())->toBeFalse()
        ->and($award->unlocks)->toBe([])
        ->and($award->xp)->toBe(230)
        ->and($award->coins)->toBe(56);
});

it('sells Monster Mouth for 500 coins and Star Vortex for 4,000, and nothing else for coins', function (): void {
    expect(progression()->price('monster-mouth'))->toBe(500)
        ->and(progression()->price('star-vortex'))->toBe(4000)
        ->and(progression()->price('alien-maw'))->toBeNull()
        ->and(progression()->price('violet-rim'))->toBeNull()
        ->and(progression()->purchase(500, 'monster-mouth', ['violet-rim']))->toBe(Purchase::Bought)
        ->and(progression()->purchase(499, 'monster-mouth', ['violet-rim']))->toBe(Purchase::TooFewCoins)
        ->and(progression()->purchase(9000, 'monster-mouth', ['violet-rim', 'monster-mouth']))->toBe(Purchase::Owned)
        ->and(progression()->purchase(9000, 'alien-maw', ['violet-rim']))->toBe(Purchase::NotForSale)
        ->and(progression()->purchase(3999, 'star-vortex', []))->toBe(Purchase::TooFewCoins);
});

it('says where a player stands with each skin: worn, owned, for coins, or waiting for a level', function (): void {
    $owned = ['violet-rim', 'monster-mouth'];

    expect(progression()->status('violet-rim', $owned, 'violet-rim'))->toBe(SkinStatus::Equipped)
        ->and(progression()->status('monster-mouth', $owned, 'violet-rim'))->toBe(SkinStatus::Owned)
        ->and(progression()->status('star-vortex', $owned, 'violet-rim'))->toBe(SkinStatus::ForSale)
        ->and(progression()->status('alien-maw', $owned, 'violet-rim'))->toBe(SkinStatus::ByLevel)
        ->and(progression()->status('alien-maw', [...$owned, 'alien-maw'], 'alien-maw'))->toBe(SkinStatus::Equipped)
        ->and(progression()->status('star-vortex', $owned, 'star-vortex'))->toBe(SkinStatus::ForSale)
        ->and(SkinStatus::Owned->owned())->toBeTrue()
        ->and(SkinStatus::ForSale->owned())->toBeFalse();
});

it('knows the level that unlocks a skin, and none for the rest', function (): void {
    expect(progression()->unlockLevel('alien-maw'))->toBe(12)
        ->and(progression()->unlockLevel('monster-mouth'))->toBeNull()
        ->and(progression()->unlockLevel('violet-rim'))->toBeNull();
});

it('turns over one settings switch at a time, keeping the rest', function (): void {
    $settings = new Settings;

    expect($settings->flipped('sound')->sound)->toBeFalse()
        ->and($settings->flipped('sound')->music)->toBeTrue()
        ->and($settings->flipped('music')->music)->toBeFalse()
        ->and($settings->flipped('haptics')->haptics)->toBeFalse()
        ->and($settings->flipped('haptics')->flipped('haptics')->haptics)->toBeTrue()
        ->and($settings->flipped('nonsense'))->toEqual($settings);
});
