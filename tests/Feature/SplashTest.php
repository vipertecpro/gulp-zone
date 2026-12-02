<?php

declare(strict_types=1);

use App\NativeComponents\Splash;
use App\Scenes\HomeScene;
use App\Ui\Logo;
use Native\Mobile\Edge\Transition;
use Native\Mobile\Testing\Native;
use Vipertecpro\Game3d\Scene;

it('sends the same world as Home, covered in night from its first frame', function (): void {
    $scene = Native::test(Splash::class)->instance();
    assert($scene instanceof Splash);
    $commands = $scene->world()->toArray();

    expect(Scene::hash($scene->world()->toArray()))->toBe(Scene::hash(resolve(HomeScene::class)->build()->toArray()))
        ->and(collect($commands)->firstWhere('cmd', 'fade'))->toMatchArray(['to' => 1.0, 'color' => '#0b0e26', 'over' => 0.0]);
});

it('gives the game the whole screen, upright, as it starts', function (): void {
    Native::test(Splash::class)
        ->assertNativeCalled('Game3d.Screen', fn (array $params): bool => $params['mode'] === 'portrait' && $params['on'] === true);
});

it('drops the wordmark in as soon as the screen is laid out, once', function (): void {
    $screen = Native::test(Splash::class)
        ->assertSet('shown', false)
        ->call('onSafeArea', 412.0, 915.0, ['top' => 37, 'bottom' => 16]);

    $first = $screen->get('shownAt');
    $screen->call('onSafeArea', 412.0, 915.0, ['top' => 37, 'bottom' => 16])
        ->assertSet('shown', true)
        ->assertSet('shownAt', $first);

    expect(Logo::state(false)['gulp'])->toMatchArray(['scale' => 0.55, 'opacity' => 0.0])
        ->and(Logo::state(true)['zone'])->toMatchArray(['scale' => 1.0, 'opacity' => 1.0, 'y' => 0.0]);
});

it('hands over to Home with a fade once the world is up, when the wordmark has shown long enough', function (): void {
    config(['gulp.splash.min_seconds' => 0.0]);

    $screen = Native::test(Splash::class)
        ->call('onSafeArea')
        ->call('onReady', '{}')
        ->assertReplacedWith('/home')
        ->assertTransition(Transition::Fade);

    expect($screen->get('leaving'))->toBeTrue();
});

it('waits on a timer when the world is up before the wordmark has shown long enough', function (): void {
    config(['gulp.splash.min_seconds' => 5.0]);

    Native::test(Splash::class)
        ->call('onSafeArea')
        ->call('onReady', '{}')
        ->assertNoNavigation()
        ->assertNativeCalled('Game3d.Commands')
        ->call('onTimer', (string) json_encode(['id' => 'another', 'count' => 1]))
        ->assertNoNavigation()
        ->call('onTimer', (string) json_encode(['id' => Splash::Done, 'count' => 1, 'last' => true]))
        ->assertReplacedWith('/home');
});
