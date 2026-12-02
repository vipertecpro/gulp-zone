<?php

declare(strict_types=1);

use App\Game\Mode;
use App\Game\Quality;
use App\Game\Skin;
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

it('opens Skins and Levels from the side, over the same running world, with a tap', function (string $method, string $to): void {
    Native::test(Home::class)
        ->call($method)
        ->assertNavigatedTo($to)
        ->assertTransition(Transition::Fade)
        ->assertNativeNotCalled('Game3d.Commands')
        ->assertNativeCalled('Game3d.Sound', fn (array $params): bool => $params['file'] === 'sfx/select_001.ogg');
})->with([['openSkins', '/skins'], ['openLevels', '/levels']]);

it('dresses the hole in the player\'s skin as the world shows', function (): void {
    $repository = resolve(ProfileRepository::class);
    $repository->unlockSkin('alien-maw');
    $repository->equipSkin('alien-maw');

    Native::test(Home::class)
        ->call('onReady', '{}')
        ->assertNativeCalled('Game3d.Commands', fn (array $params): bool => sent($params, ['cmd' => 'material', 'entity' => HoleRig::Funnel, 'set' => ['baseColor' => Skin::AlienMaw->funnel()]])
            && sent($params, ['cmd' => 'material', 'entity' => HoleRig::Rim]));
});

it('badges Skins once the coins buy a skin, and says what PLAY starts', function (): void {
    $repository = resolve(ProfileRepository::class);

    Native::test(Home::class)
        ->assertSee('Skins')
        ->assertDontSee('Skins, new')
        ->assertSee('Timed');

    $profile = $repository->load();
    $profile->coins = 500;
    $repository->save($profile);

    Native::test(Home::class)
        ->assertSee('Skins, new')
        ->call('pickMode', 'levels')
        ->assertSee('Level 1');
});

it('plays the music loop at the menu volume once the world is up', function (): void {
    Native::test(Home::class)
        ->call('onReady', '{}')
        ->assertNativeCalled('Game3d.Audio', fn (array $params): bool => $params === ['effects' => 1, 'music' => 0.7])
        ->assertNativeCalled('Game3d.Music', fn (array $params): bool => $params === ['action' => 'play', 'folder' => 'music', 'fade' => 1.5, 'crossfade' => 3]);
});

it('keeps the music stopped while Music is off', function (): void {
    $repository = resolve(ProfileRepository::class);
    $repository->saveSettings($repository->settings()->flipped('music'));

    Native::test(Home::class)
        ->call('onReady', '{}')
        ->assertNativeCalled('Game3d.Music', fn (array $params): bool => $params === ['action' => 'stop'])
        ->assertNativeCalledTimes('Game3d.Music', 1);
});

it('turns a setting over from its switch, and saves it', function (): void {
    Native::test(Home::class)
        ->call('openSettings')
        ->call('toggleSetting', 'music')
        ->assertSet('music', false)
        ->assertSee('Off')
        ->call('toggleSetting', 'music')
        ->assertSet('music', true);

    expect(resolve(ProfileRepository::class)->load()->fresh()?->music)->toBeTrue();
});

it('opens Levels mode\'s path over the same running world', function (): void {
    Native::test(Home::class)
        ->call('pickMode', 'levels')
        ->call('play')
        ->assertSet('leaving', true)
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
        ->assertNativeCalled('Game3d.Audio', fn (array $params): bool => $params === ['effects' => 0, 'music' => 0.7])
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
