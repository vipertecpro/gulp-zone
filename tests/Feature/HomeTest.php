<?php

declare(strict_types=1);

use App\Game\Mode;
use App\Game\Quality;
use App\NativeComponents\Home;
use App\Services\ProfileRepository;
use Native\Mobile\Edge\Transition;
use Native\Mobile\Testing\Native;

it('shows the menu: the coins, the level, the chosen mode and its line, and Play', function (): void {
    $repository = resolve(ProfileRepository::class);
    $profile = $repository->load();
    $profile->coins = 1250;
    $profile->xp = 150;
    $repository->save($profile);

    Native::test(Home::class)
        ->assertSet('coins', 1250)
        ->assertSet('level', 2)
        ->assertSee('1,250')
        ->assertSee('PLAY')
        ->assertSee('Timed')
        ->assertSee(Mode::Timed->line());
});

it('lifts the night once the world shows, every time it shows', function (): void {
    Native::test(Home::class)
        ->call('onReady', '{}')
        ->call('onReady', '{}')
        ->assertNativeCalledTimes('Game3d.Audio', 2)
        ->assertSet('leaving', false);
});

it('saves the mode picked, with a tap sound', function (): void {
    Native::test(Home::class)
        ->call('pickMode', 'solo')
        ->assertSet('mode', 'solo')
        ->assertSee(Mode::Solo->line())
        ->assertNativeCalled('Game3d.Sound', fn (array $params): bool => $params['file'] === 'sfx/select_001.ogg')
        ->assertNativeCalled('Device.Vibrate')
        ->call('pickMode', 'nonsense')
        ->assertSet('mode', 'solo');

    expect(resolve(ProfileRepository::class)->load()->fresh()?->mode)->toBe(Mode::Solo);
});

it('starts a Timed round: the night falls, then Play opens with a fade', function (): void {
    Native::test(Home::class)
        ->call('play')
        ->assertSet('leaving', true)
        ->assertNoNavigation()
        ->call('onFade', (string) json_encode(['to' => 0]))
        ->assertNoNavigation()
        ->call('onFade', (string) json_encode(['to' => 1]))
        ->assertNavigatedTo('/play')
        ->assertTransition(Transition::Fade);
});

it('opens the coming-next sheet for modes and skins not built yet, and closes it', function (string $mode): void {
    Native::test(Home::class)
        ->call('pickMode', $mode)
        ->call('play')
        ->assertSet('leaving', false)
        ->assertSet('soon', $mode)
        ->assertSee('Coming next')
        ->call('closeSoon')
        ->assertSet('soon', null)
        ->call('openSkins')
        ->assertSet('soon', 'skins')
        ->assertSee('Monster Mouth');
})->with(['levels', 'battle', 'solo']);

it('saves each setting as it changes, and applies sound, music and quality', function (): void {
    Native::test(Home::class)
        ->call('openSettings')
        ->assertSet('settingsOpen', true)
        ->assertSee('Haptics')
        ->set('sound', false)
        ->set('haptics', false)
        ->call('setQuality', 'low')
        ->call('setQuality', 'ultra')
        ->assertSet('quality', 'low')
        ->assertNativeCalled('Game3d.Audio', fn (array $params): bool => $params === ['effects' => 0, 'music' => 1])
        ->call('closeSettings')
        ->assertSet('settingsOpen', false);

    $settings = resolve(ProfileRepository::class)->load()->fresh()?->settings();
    expect($settings?->sound)->toBeFalse()
        ->and($settings?->haptics)->toBeFalse()
        ->and($settings?->music)->toBeTrue()
        ->and($settings?->quality)->toBe(Quality::Low);
});

it('stays quiet and still once sound and haptics are off', function (): void {
    $screen = Native::test(Home::class)->set('sound', false)->set('haptics', false);
    $sounds = count($screen->bridge()->callsTo('Game3d.Sound'));
    $buzzes = count($screen->bridge()->callsTo('Device.Vibrate'));

    $screen->call('pickMode', 'levels')->call('openSettings');

    expect($screen->bridge()->callsTo('Game3d.Sound'))->toHaveCount($sounds)
        ->and($screen->bridge()->callsTo('Device.Vibrate'))->toHaveCount($buzzes);
});
