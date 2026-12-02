<?php

declare(strict_types=1);

use App\Game\Skin;
use App\NativeComponents\Skins;
use App\Scenes\HoleRig;
use App\Scenes\HomeScene;
use App\Services\ProfileRepository;
use Native\Mobile\Edge\Transition;
use Native\Mobile\Testing\Native;
use Vipertecpro\Game3d\Facades\Game3d;
use Vipertecpro\Game3d\Scene;

function with_coins(int $coins): void
{
    $repository = resolve(ProfileRepository::class);
    $profile = $repository->load();
    $profile->coins = $coins;
    $repository->save($profile);
}

it('shows a new player every skin: Violet Rim worn, the prices in coins and the level Alien Maw needs', function (): void {
    Native::test(Skins::class)
        ->assertSet('viewing', 'violet-rim')
        ->assertSee('SKINS')
        ->assertSee('Violet Rim, worn, on show')
        ->assertSee('Monster Mouth, 500 coins')
        ->assertSee('Alien Maw, unlocks at level 12')
        ->assertSee('Star Vortex, 4,000 coins')
        ->assertSee('COMMON')
        ->assertSee('WEARING IT');
});

it('puts a tapped skin on the stage, and the arrows step round them all', function (): void {
    Native::test(Skins::class)
        ->call('show', 'alien-maw')
        ->assertSet('viewing', 'alien-maw')
        ->assertSee('RARE')
        ->assertSee('REACH LEVEL 12')
        ->assertNativeCalled('Game3d.Sound', fn (array $params): bool => $params['file'] === 'sfx/select_001.ogg')
        ->call('step', 1)
        ->assertSet('viewing', 'star-vortex')
        ->assertSee('LEGENDARY')
        ->call('step', 1)
        ->assertSet('viewing', 'violet-rim')
        ->call('step', -1)
        ->assertSet('viewing', 'star-vortex')
        ->call('show', 'nonsense')
        ->assertSet('viewing', 'star-vortex');
});

it('buys a skin with coins and wears it at once: the price comes off, NEW SKIN! pops and the hole is dressed in it', function (): void {
    with_coins(620);

    Native::test(Skins::class)
        ->call('show', 'monster-mouth')
        ->assertSee('UNLOCK · 500')
        ->call('act')
        ->assertSet('coins', 120)
        ->assertSet('bought', 'monster-mouth')
        ->assertSee('NEW SKIN!')
        ->assertSee('WEARING IT')
        ->assertNativeCalled('Game3d.Sound', fn (array $params): bool => $params['file'] === 'sfx/confirmation_004.ogg')
        ->assertNativeCalled('Game3d.Commands', fn (array $params): bool => sent($params, ['cmd' => 'material', 'entity' => HoleRig::Funnel, 'set' => ['baseColor' => Skin::MonsterMouth->funnel()]])
            && sent($params, ['cmd' => 'tween', 'id' => Skins::Pop]));

    $profile = resolve(ProfileRepository::class)->load()->fresh();
    expect($profile?->coins)->toBe(120)
        ->and($profile?->owned_skins)->toBe(['violet-rim', 'monster-mouth'])
        ->and($profile?->equipped_skin)->toBe('monster-mouth');
});

it('says how many coins a skin still needs, and sells nothing short or by level', function (): void {
    with_coins(380);

    Native::test(Skins::class)
        ->call('show', 'monster-mouth')
        ->assertSee('NEED 120 MORE')
        ->call('act')
        ->assertSet('coins', 380)
        ->assertSet('bought', null)
        ->call('show', 'alien-maw')
        ->call('act')
        ->assertSet('bought', null)
        ->assertNativeNotCalled('Game3d.Commands');

    expect(resolve(ProfileRepository::class)->load()->fresh()?->owned_skins)->toBe(['violet-rim']);
});

it('wears a skin the player owns on EQUIP, and dresses the hole in it', function (): void {
    resolve(ProfileRepository::class)->unlockSkin('alien-maw');

    Native::test(Skins::class)
        ->call('show', 'alien-maw')
        ->assertSee('EQUIP')
        ->call('act')
        ->assertSee('WEARING IT')
        ->assertSet('bought', null)
        ->assertNativeCalled('Game3d.Sound', fn (array $params): bool => $params['file'] === 'sfx/confirmation_001.ogg')
        ->assertNativeCalled('Game3d.Commands', fn (array $params): bool => sent($params, ['cmd' => 'material', 'entity' => HoleRig::Rim, 'set' => ['baseColor' => Skin::AlienMaw->rim(), 'emissive' => Skin::AlienMaw->rim()]]));

    expect(resolve(ProfileRepository::class)->load()->fresh()?->equipped_skin)->toBe('alien-maw');
});

it('shows Home\'s world, dimmed, in the player\'s skin, and goes back on the button and the phone\'s', function (string $how): void {
    $screen = Native::test(Skins::class)
        ->call('onReady', '{}')
        ->assertNativeCalled('Game3d.Commands', fn (array $params): bool => sent($params, ['cmd' => 'fade', 'over' => config()->float('gulp.home.reveal')])
            && sent($params, ['cmd' => 'material', 'entity' => HoleRig::Funnel, 'set' => ['baseColor' => Skin::VioletRim->funnel()]]));
    $skins = $screen->instance();
    assert($skins instanceof Skins);

    expect(Scene::hash($skins->world()->toArray()))->toBe(Scene::hash(resolve(HomeScene::class)->build()->toArray()));

    $screen->call($how)->assertWentBack()->assertTransition(Transition::Fade);
})->with(['close', 'onBackPressed']);

it('dresses the hole in every skin with commands the engine takes', function (Skin $skin): void {
    $batch = resolve(HoleRig::class)->wear(Game3d::scene('gulp'), $skin);

    expect($batch->validate())->toBe([])
        ->and(collect($batch->toArray())->where('cmd', 'material'))->toHaveCount(3);
})->with(Skin::cases());
