<?php

declare(strict_types=1);

use App\Game\PropKind;
use App\Game\Route;

it('measures a way through from where its movers come in to where they leave, facing along each leg', function (): void {
    $route = new Route('corner', array_fill(0, 2, PropKind::Person), [[0.0, -10.0], [0.0, 0.0], [6.0, 0.0]], 1.2);

    expect($route->length())->toBe(16.0)
        ->and($route->legs())->toBe(2)
        ->and($route->distanceTo(2))->toBe(16.0)
        ->and($route->at(4.0))->toMatchArray(['x' => 0.0, 'z' => -6.0, 'yaw' => 0.0, 'leg' => 0])
        ->and($route->at(13.0))->toMatchArray(['x' => 3.0, 'z' => 0.0, 'yaw' => 90.0, 'leg' => 1])
        // Held to its ends either side.
        ->and($route->at(99.0))->toMatchArray(['x' => 6.0, 'z' => 0.0])
        ->and($route->at(-1.0))->toMatchArray(['x' => 0.0, 'z' => -10.0])
        ->and($route->walked())->toBeTrue();
});

it('waits for the signal phase of the way its lane runs: along z is 0, along x is 1', function (): void {
    expect(new Route('north', [PropKind::Car], [[2.0, -30.0], [2.0, 30.0]], 5.0)->phase())->toBe(0)
        ->and(new Route('west', [PropKind::Van], [[30.0, 2.0], [-30.0, 2.0]], 5.0)->phase())->toBe(1);
});

it('finds where it passes near another way, and only there', function (): void {
    $lane = new Route('lane', [PropKind::Car], [[0.0, -20.0], [0.0, 20.0]], 5.0);
    $walk = new Route('walk', [PropKind::Person], [[-20.0, 5.0], [20.0, 5.0]], 1.0);
    $far = new Route('far', [PropKind::Person], [[-20.0, 30.0], [20.0, 30.0]], 1.0);
    [[$from, $to]] = $lane->near($walk, 2.0);

    // Crossing square on: within 2 m of the walk from 3 m to 7 m along z, so 23 m to 27 m along the lane.
    expect($from)->toEqualWithDelta(23.0, 0.001)
        ->and($to)->toEqualWithDelta(27.0, 0.001)
        ->and($walk->near($lane, 2.0)[0][0])->toEqualWithDelta(18.0, 0.001)
        ->and($lane->near($far, 2.0))->toBe([])
        ->and(Route::joined([[5.0, 6.0], [0.0, 2.0], [2.5, 3.0]], 0.5))->toBe([[0.0, 3.0], [5.0, 6.0]])
        ->and(Route::toSegment([1.0, 5.0], [0.0, 0.0], [0.0, 2.0]))->toEqualWithDelta(hypot(1.0, 3.0), 1e-9)
        ->and(Route::wrap(190.0))->toBe(-170.0)
        ->and(Route::heading([0.0, 0.0], [1.0, 0.0]))->toBe(90.0);
});

it('refuses a way of things that do not move, of people and vehicles together, or with points in one place', function (): void {
    expect(fn (): Route => new Route('bad', [PropKind::Tree], [[0.0, 0.0], [1.0, 0.0]], 1.0))->toThrow(InvalidArgumentException::class, 'does not move')
        ->and(fn (): Route => new Route('bad', [PropKind::Person, PropKind::Car], [[0.0, 0.0], [1.0, 0.0]], 1.0))->toThrow(InvalidArgumentException::class, 'their own ways')
        ->and(fn (): Route => new Route('bad', [PropKind::Person], [[0.0, 0.0]], 1.0))->toThrow(InvalidArgumentException::class, 'at least two points')
        ->and(fn (): Route => new Route('bad', [PropKind::Person], [[1.0, 1.0], [1.0, 1.0]], 1.0))->toThrow(InvalidArgumentException::class, 'same place')
        ->and(fn (): Route => new Route('bad', [PropKind::Person], [[0.0, 0.0], [1.0, 0.0]], 0.0))->toThrow(InvalidArgumentException::class, 'speed above 0');
});
