<?php

declare(strict_types=1);

use App\Game\Mode;
use App\Game\Quality;
use App\NativeComponents\Home;
use App\NativeComponents\Play;
use App\NativeComponents\Results;
use App\Scenes\HoleRig;
use App\Scenes\RoundStage;
use App\Services\ProfileRepository;
use Native\Mobile\Edge\Transition;
use Native\Mobile\Testing\Native;

it('shows the menu: the coins, the level, the chosen mode and its line, and Play', function (): void {
    $repository = resolve(ProfileRepository::class);
    $profile = $repository->load();
    $profile->coins = 1250;
    $profile->xp = 400;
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

it('hands the running world to a round at once: the menu fades, the city stays', function (string $mode): void {
    Native::test(Home::class)
        ->call('pickMode', $mode)
        ->call('play')
        ->assertSet('leaving', true)
        ->assertSet('soon', null)
        ->assertNavigatedTo('/play')
        ->assertTransition(Transition::Fade)
        ->assertNativeNotCalled('Game3d.Commands')
        ->assertNativeCalled('Game3d.Sound', fn (array $params): bool => $params['file'] === 'sfx/confirmation_001.ogg');
})->with(['timed', 'solo']);

it('runs the whole loop: Home, a round, Results, Play again, Results, then Home with what was banked', function (): void {
    $over = (string) json_encode(['id' => RoundStage::Clock, 'count' => 90]);
    $results = (string) json_encode(['id' => RoundStage::Results, 'count' => 1, 'last' => true]);
    $cone = (string) json_encode(['a' => HoleRig::Bottom, 'b' => 'cone-0']);
    $night = (string) json_encode(['to' => 1]);

    $home = Native::test(Home::class);
    $round = $home->call('play')->followNavigation()
        ->assertScreen(Play::class)
        ->call('onReady', '{}')
        ->call('onCollision', $cone)
        ->call('onTimer', $over)
        ->call('onTimer', $results);
    $again = $round->followNavigation()
        ->assertScreen(Results::class)
        ->assertSee('+200 XP')
        ->call('playAgain')
        ->call('onFade', $night)
        ->followNavigation()
        ->assertScreen(Play::class)
        ->assertSet('score', 0)
        ->call('onTimer', $over)
        ->call('onTimer', $results)
        ->followNavigation()
        ->assertScreen(Results::class)
        ->assertSee('BEST 200')
        ->call('home')
        ->call('onFade', $night);

    $again->goBack()
        ->assertScreen(Home::class)
        ->assertSet('leaving', false)
        ->assertSet('coins', 100)
        ->assertSet('level', 2);
});

it('offers Levels, Timed and Solo, and keeps Battle for version 2', function (): void {
    $repository = resolve(ProfileRepository::class);
    $profile = $repository->load();
    $profile->mode = Mode::Battle;
    $repository->save($profile);

    Native::test(Home::class)
        ->assertSet('mode', Mode::Timed->value)
        ->assertSee('Levels')
        ->assertSee('Solo')
        ->assertDontSee('Battle')
        ->call('pickMode', 'battle')
        ->assertSet('mode', Mode::Timed->value);

    expect(Mode::picker())->toBe([Mode::Levels, Mode::Timed, Mode::Solo]);
});

it('opens the coming-next sheet for skins, and closes it', function (): void {
    Native::test(Home::class)
        ->call('openSkins')
        ->assertSet('soon', 'skins')
        ->assertSee('Coming next')
        ->assertSee('Monster Mouth')
        ->call('closeSoon')
        ->assertSet('soon', null);
});

it('opens Levels mode\'s path over the same running world', function (): void {
    Native::test(Home::class)
        ->call('pickMode', 'levels')
        ->call('play')
        ->assertSet('leaving', true)
        ->assertSet('soon', null)
        ->assertNavigatedTo('/levels')
        ->assertTransition(Transition::Fade)
        ->assertNativeNotCalled('Game3d.Commands');
});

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
