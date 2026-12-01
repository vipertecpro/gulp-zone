<?php

declare(strict_types=1);

use App\Game\Layout;
use App\Game\PropKind;
use App\Game\Route;

it('measures its loop and sets its movers off evenly round it, facing along their legs', function (): void {
    $route = new Route('block', array_fill(0, 4, PropKind::Person), [[0.0, 0.0], [0.0, 10.0], [4.0, 10.0], [4.0, 0.0]], 1.2);

    expect($route->length())->toBe(28.0)
        ->and($route->start(0))->toBe(['x' => 0.0, 'z' => 0.0, 'yaw' => 0.0, 'leg' => 0])
        ->and($route->start(1))->toBe(['x' => 0.0, 'z' => 7.0, 'yaw' => 0.0, 'leg' => 0])
        ->and($route->start(2))->toBe(['x' => 4.0, 'z' => 10.0, 'yaw' => 180.0, 'leg' => 2])
        ->and($route->start(3))->toBe(['x' => 4.0, 'z' => 3.0, 'yaw' => 180.0, 'leg' => 2])
        ->and($route->at(11.0))->toBe(['x' => 1.0, 'z' => 10.0, 'yaw' => 90.0, 'leg' => 1])
        ->and($route->walked())->toBeTrue();
});

it('tells each corner where to head next, how long it takes and which way to turn, the short way round', function (): void {
    $route = new Route('block', [PropKind::Car], [[0.0, 0.0], [0.0, 10.0], [-4.0, 10.0], [-4.0, 0.0]], 2.0);
    $corners = $route->corners(0.5, 0.6);

    // Turned 0.5 m before (0, 10), it heads 4 m across to (-4, 10): about 2 s at 2 m/s, turning left a quarter.
    expect($corners[1])->toMatchArray(['at' => [0.0, 10.0], 'to' => [-4.0, 10.0], 'turn' => 0.6])
        ->and($corners[1]['seconds'])->toEqualWithDelta(2.0, 0.01)
        ->and($corners[1]['yaw'])->toEqualWithDelta(-83.0, 1.0)
        // Each left turn is a quarter from the way it came in; the last carries on past -180 rather than spinning back.
        ->and($corners[2]['yaw'])->toEqualWithDelta(-177.0, 1.0)
        ->and($corners[3]['yaw'])->toBeLessThan(-180.0)
        ->and($corners[3]['yaw'] - $corners[2]['yaw'])->toBeGreaterThan(-180.0)->toBeLessThan(0.0)
        ->and(Route::wrap(190.0))->toBe(-170.0)
        ->and(Route::heading([0.0, 0.0], [1.0, 0.0]))->toBe(90.0);
});

it('cuts each corner where its sensor turns a mover, and gives a short leg less time to turn', function (): void {
    $route = new Route('hop', [PropKind::Person], [[0.0, 0.0], [0.0, 1.0], [0.4, 1.0], [0.4, 0.0]], 1.0);
    $path = $route->path(0.3);

    expect($path[1][1])->toBeLessThan(1.0)->toBeGreaterThan(0.6)
        ->and($route->corners(0.3, 0.6)[1]['turn'])->toBeLessThan(0.6);
});

it('lays a shuttle there and back, out in the left lane and round each end in half circles', function (): void {
    $corners = Layout::shuttle([0.0, 0.0], [0.0, 10.0], 4.0, 2);

    expect($corners)->toBe([[2.0, 0.0], [2.0, 10.0], [0.0, 12.0], [-2.0, 10.0], [-2.0, 0.0], [0.0, -2.0]]);
});

it('refuses a route of things that do not move, of people and vehicles together, or with corners in one place', function (): void {
    expect(fn (): Route => new Route('bad', [PropKind::Tree], [[0.0, 0.0], [1.0, 0.0]], 1.0))->toThrow(InvalidArgumentException::class, 'does not move')
        ->and(fn (): Route => new Route('bad', [PropKind::Person, PropKind::Car], [[0.0, 0.0], [1.0, 0.0]], 1.0))->toThrow(InvalidArgumentException::class, 'loops of their own')
        ->and(fn (): Route => new Route('bad', [PropKind::Person], [[0.0, 0.0]], 1.0))->toThrow(InvalidArgumentException::class, 'at least two corners')
        ->and(fn (): Route => new Route('bad', [PropKind::Person], [[1.0, 1.0], [1.0, 1.0]], 1.0))->toThrow(InvalidArgumentException::class, 'same place')
        ->and(fn (): Route => new Route('bad', [PropKind::Person], [[0.0, 0.0], [1.0, 0.0]], 0.0))->toThrow(InvalidArgumentException::class, 'speed above 0');
});
