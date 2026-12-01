<?php

declare(strict_types=1);

use App\NativeComponents\Play;
use App\Scenes\HoleRig;
use Native\Mobile\Testing\Native;

function fell(string $id): string
{
    return (string) json_encode(['a' => HoleRig::Bottom, 'b' => $id, 'speed' => 3.0, 'at' => [0, -5, 20]]);
}

it('scores a thing that reached the bottom of the shaft, once', function (): void {
    Native::test(Play::class)
        ->call('onCollision', fell('cone-0'))
        ->assertSet('basePoints', 200)
        ->assertSet('score', 200)
        ->call('onCollision', fell('cone-0'))
        ->assertSet('basePoints', 200);
});

it('ignores collisions that are not with the bottom sensor, and ids it does not know', function (): void {
    Native::test(Play::class)
        ->call('onCollision', (string) json_encode(['a' => 'car-0', 'b' => 'cone-0']))
        ->call('onCollision', fell('rocket-9'))
        ->call('onCollision', 'not json')
        ->assertSet('basePoints', 0);
});

it('grows a tier once the base points reach it', function (): void {
    $screen = Native::test(Play::class);
    foreach (range(0, 9) as $index) {
        $screen->call('onCollision', fell('bench-'.$index));
    }
    $screen->assertSet('basePoints', 7500)->assertSet('tier', 2);
});

it('counts the round down and stops the hole at nightfall', function (): void {
    Native::test(Play::class)
        ->assertSet('secondsLeft', 90)
        ->call('onTimer', (string) json_encode(['id' => Play::Clock, 'count' => 30]))
        ->assertSet('secondsLeft', 60)
        ->call('onTimer', (string) json_encode(['id' => Play::Clock, 'count' => 90, 'last' => true]))
        ->assertSet('secondsLeft', 0)
        ->assertSet('over', true)
        ->assertSee('Nightfall');
});

it('plays itself when autoplay is on: off to the nearest cone, then the next after each swallow', function (): void {
    config()->set('gulpzone.autoplay', true);

    Native::test(Play::class)
        ->call('onReady', '{}')
        ->assertSet('target', 'cone-0')
        ->call('onCollision', fell('cone-0'))
        ->assertSet('target', 'cone-1');
});

it('gives up on a target it has not swallowed in two seconds and picks another', function (): void {
    config()->set('gulpzone.autoplay', true);

    Native::test(Play::class)
        ->call('onReady', '{}')
        ->call('onTimer', (string) json_encode(['id' => Play::Pilot, 'count' => 1]))
        ->assertSet('target', 'cone-1')
        ->assertSet('skipped', ['cone-0' => true]);
});

it('stays under the player\'s finger when autoplay is off', function (): void {
    Native::test(Play::class)->call('onReady', '{}')->assertSet('target', null);
});
