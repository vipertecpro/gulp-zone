<?php

declare(strict_types=1);

use App\Game\Award;
use App\Game\Mode;
use App\Game\Quality;
use App\Game\Settings;
use App\Services\ProfileRepository;

use function Pest\Laravel\assertDatabaseCount;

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
