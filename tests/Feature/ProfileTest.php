<?php

declare(strict_types=1);

use App\Game\Award;
use App\Game\Mode;
use App\Game\Purchase;
use App\Game\Quality;
use App\Game\Settings;
use App\Models\LevelResult;
use App\Models\Profile;
use App\Models\SkinUnlock;
use App\Services\ProfileRepository;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseEmpty;

it('makes the one profile on first use, with the starting skin owned and worn and everything on', function (): void {
    $profile = resolve(ProfileRepository::class)->load();

    assertDatabaseCount('profiles', 1);
    expect($profile->coins)->toBe(0)
        ->and($profile->xp)->toBe(0)
        ->and($profile->owned_skins)->toBe(['violet-rim'])
        ->and($profile->equipped_skin)->toBe('violet-rim')
        ->and($profile->settings())->toEqual(new Settings(true, true, true, Quality::Auto))
        ->and($profile->mode)->toBe(Mode::Timed)
        ->and($profile->level_stars)->toBe([]);
});

it('keeps one row however often it is loaded, and reads back what was saved', function (): void {
    $repository = resolve(ProfileRepository::class);
    $repository->saveSettings(new Settings(sound: false, music: true, haptics: false, quality: Quality::Low));
    $repository->chooseMode(Mode::Solo);

    $fresh = new ProfileRepository;

    assertDatabaseCount('profiles', 1);
    expect($fresh->settings())->toEqual(new Settings(false, true, false, Quality::Low))
        ->and($fresh->load()->mode)->toBe(Mode::Solo);
});

it('banks an award: coins and XP added, new skins owned once', function (): void {
    $repository = resolve(ProfileRepository::class);
    $repository->award(new Award(120, 900, 1, 3, ['monster-mouth']));
    $profile = $repository->award(new Award(30, 100, 3, 3, ['monster-mouth']));

    expect($profile->coins)->toBe(150)
        ->and($profile->xp)->toBe(1000)
        ->and($profile->owned_skins)->toBe(['violet-rim', 'monster-mouth'])
        ->and($profile->owns('monster-mouth'))->toBeTrue()
        ->and($profile->owns('star-vortex'))->toBeFalse()
        ->and((new ProfileRepository)->load()->coins)->toBe(150);
});

it('keeps the best stars won on each level', function (): void {
    $repository = resolve(ProfileRepository::class);
    $repository->recordStars('sunset-square', 2);
    $repository->recordStars('sunset-square', 1);
    $profile = $repository->recordStars('old-town', 3);

    expect($profile->level_stars)->toBe(['old-town' => 3, 'sunset-square' => 2]);
});

it('keeps each level\'s best score apart from its best stars', function (): void {
    $repository = resolve(ProfileRepository::class);
    $repository->recordStars('sunset-square', 3, 40_000);
    $repository->recordStars('sunset-square', 1, 95_000);

    $result = LevelResult::query()->sole();

    expect($result->best_stars)->toBe(3)
        ->and($result->best_score)->toBe(95_000);
});

it('unlocks a skin once, with the moment it was unlocked', function (): void {
    $repository = resolve(ProfileRepository::class);
    $repository->unlockSkin('alien-maw');
    $profile = $repository->unlockSkin('alien-maw');

    expect($profile->owned_skins)->toBe(['violet-rim', 'alien-maw'])
        ->and(SkinUnlock::query()->where('skin_id', 'alien-maw')->sole()->unlocked_at)->not->toBeNull();
});

it('raises the version with every save, for online sync to compare', function (): void {
    $repository = resolve(ProfileRepository::class);
    $start = $repository->load()->version;
    $repository->chooseMode(Mode::Solo);
    $repository->saveSettings(new Settings(music: false));
    $repository->award(new Award(10, 10, 1, 1, []));

    expect($repository->load()->version)->toBe($start + 3)
        ->and($repository->load()->fresh()?->version)->toBe($start + 3);
});

it('opens a saved profile with its stars and skins, making no second row', function (): void {
    Profile::factory()
        ->has(SkinUnlock::factory()->state(['skin_id' => 'violet-rim']))
        ->has(SkinUnlock::factory()->state(['skin_id' => 'star-vortex']))
        ->has(LevelResult::factory()->state(['level_id' => 'sunset-square', 'best_stars' => 2]))
        ->create(['coins' => 900, 'version' => 12]);

    $profile = resolve(ProfileRepository::class)->load();

    assertDatabaseCount('profiles', 1);
    expect($profile->coins)->toBe(900)
        ->and($profile->version)->toBe(12)
        ->and($profile->owned_skins)->toBe(['violet-rim', 'star-vortex'])
        ->and($profile->level_stars)->toBe(['sunset-square' => 2]);
});

it('takes the profile\'s rows with it when it is deleted', function (): void {
    $profile = Profile::factory()->has(SkinUnlock::factory())->has(LevelResult::factory()->count(2))->create();

    $profile->delete();

    assertDatabaseEmpty('skin_unlocks');
    assertDatabaseEmpty('level_results');
});

it('banks a round in one save: the award, and the mode\'s best on the level where it beats it', function (): void {
    $repository = resolve(ProfileRepository::class);
    $start = $repository->load()->version;
    $repository->bankRound(new Award(50, 500, 1, 3, ['monster-mouth']), Mode::Timed, 'sunset-square', 2, 500);
    $profile = $repository->bankRound(new Award(10, 100, 3, 3, []), Mode::Timed, 'sunset-square', 1, 100);

    expect($profile->coins)->toBe(60)
        ->and($profile->xp)->toBe(600)
        ->and($profile->owned_skins)->toBe(['violet-rim', 'monster-mouth'])
        ->and($profile->version)->toBe($start + 2)
        ->and($repository->best(Mode::Timed, 'sunset-square'))->toBe(500)
        ->and(LevelResult::query()->sole()->best_stars)->toBe(2);
});

it('keeps each mode\'s best apart, and only Levels results as level stars', function (): void {
    $repository = resolve(ProfileRepository::class);
    $repository->bankRound(new Award(0, 0, 1, 1, []), Mode::Timed, 'sunset-square', 3, 9000);
    $repository->bankRound(new Award(0, 0, 1, 1, []), Mode::Solo, 'sunset-square', 1, 4000);
    $profile = $repository->recordStars('sunset-square', 2, 1200);

    expect($repository->best(Mode::Timed, 'sunset-square'))->toBe(9000)
        ->and($repository->best(Mode::Solo, 'sunset-square'))->toBe(4000)
        ->and($repository->best(Mode::Levels, 'sunset-square'))->toBe(1200)
        ->and($repository->best(Mode::Timed, 'old-town'))->toBe(0)
        ->and($profile->level_stars)->toBe(['sunset-square' => 2]);
    assertDatabaseCount('level_results', 3);
});

it('buys a skin with coins: the price comes off and the skin is owned, in one save', function (): void {
    $repository = resolve(ProfileRepository::class);
    $profile = $repository->load();
    $profile->coins = 600;
    $repository->save($profile);
    $version = $repository->load()->version;

    expect($repository->buySkin('monster-mouth'))->toBe(Purchase::Bought);
    $bought = new ProfileRepository()->load();

    expect($bought->coins)->toBe(100)
        ->and($bought->owned_skins)->toBe(['violet-rim', 'monster-mouth'])
        ->and($bought->version)->toBe($version + 1)
        ->and($repository->buySkin('monster-mouth'))->toBe(Purchase::Owned)
        ->and($repository->buySkin('star-vortex'))->toBe(Purchase::TooFewCoins)
        ->and($repository->buySkin('alien-maw'))->toBe(Purchase::NotForSale)
        ->and(new ProfileRepository()->load()->coins)->toBe(100);
});

it('wears only a skin the player owns, and keeps the choice', function (): void {
    $repository = resolve(ProfileRepository::class);
    $version = $repository->load()->version;

    expect($repository->equipSkin('monster-mouth'))->toBeFalse()
        ->and($repository->load()->equipped_skin)->toBe('violet-rim')
        ->and($repository->unlockSkin('monster-mouth')->owns('monster-mouth'))->toBeTrue()
        ->and($repository->equipSkin('monster-mouth'))->toBeTrue()
        ->and(new ProfileRepository()->load()->equipped_skin)->toBe('monster-mouth')
        ->and(new ProfileRepository()->load()->version)->toBe($version + 2);
});
