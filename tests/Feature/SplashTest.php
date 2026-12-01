<?php

declare(strict_types=1);

use App\NativeComponents\Splash;
use App\Scenes\HomeScene;
use App\Ui\Logo;
use Native\Mobile\Edge\Transition;
use Native\Mobile\Testing\Native;
use Vipertecpro\Game3d\Facades\Game3d;
use Vipertecpro\Game3d\Scene;

it('sends the same world as Home, covered in night from its first frame', function (): void {
    $scene = Native::test(Splash::class)->instance();
    assert($scene instanceof Splash);
    $commands = $scene->world()->toArray();

    expect(Scene::hash($scene->world()->toArray()))->toBe(Scene::hash(resolve(HomeScene::class)->build()->toArray()))
        ->and(collect($commands)->firstWhere('cmd', 'fade'))->toMatchArray(['to' => 1.0, 'color' => '#0b0e26', 'over' => 0.0]);
});

it('plays the logo once the world is up, once, then hands over to Home with a fade', function (): void {
    $screen = Native::test(Splash::class)
        ->call('onReady', '{}')
        ->call('onReady', '{}')
        ->assertSet('revealing', true)
        ->assertNativeCalledTimes('Game3d.Audio', 1)
        ->call('onTimer', (string) json_encode(['id' => 'another', 'count' => 1]))
        ->assertNoNavigation()
        ->call('onTimer', (string) json_encode(['id' => Splash::Done, 'count' => 1, 'last' => true]))
        ->assertReplacedWith('/home')
        ->assertTransition(Transition::Fade);

    expect($screen->get('leaving'))->toBeTrue();
});

it('builds the reveal the wordmark is bound to: two staggered words, then the glow', function (): void {
    $tweens = collect(Logo::reveal(Game3d::scene('gulp'))->toArray())->keyBy('id');

    expect($tweens->keys()->all())->toBe([Logo::Gulp, Logo::Zone, Logo::Glow])
        ->and($tweens->pluck('delay')->all())->toBe([0.05, 0.25, 0.55])
        ->and($tweens->pluck('entity')->filter()->all())->toBe([]);
});
