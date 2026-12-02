<?php

declare(strict_types=1);

use App\Game\Motion;
use App\Game\PropKind;
use App\Game\Route;
use App\Game\Signals;
use App\Game\Timeline;
use App\Game\Traffic;
use App\Game\TrafficRules;
use App\Game\Turn;

/*
| The city's timing (App\Game\Traffic): fixed-time signals, every mover's
| timeline over the repeat, vehicles waiting at red and people timed into
| their crossings' greens.
*/

function traffic_rules(float $leeway = 0.2): TrafficRules
{
    return new TrafficRules(['person' => [0.6, 0.6], 'car' => [1.85, 3.9], 'van' => [2.0, 4.9]], leeway: $leeway);
}

/**
 * A crossroads of one northbound lane and one eastbound walk across it.
 *
 * @param  positive-int  $cars
 * @param  positive-int  $walkers
 * @return array<string, Route>
 */
function crossroads(int $cars = 2, int $walkers = 3, float $walk = 1.1): array
{
    return [
        'lane' => new Route('lane', array_fill(0, $cars, PropKind::Car), [[2.0, -40.0], [2.0, 40.0]], 5.0),
        'walk' => new Route('walk', array_fill(0, $walkers, PropKind::Person), [[-30.0, 6.0], [30.0, 6.0]], $walk),
    ];
}

/**
 * @param  array<string, Route>  $routes
 * @return array<string, list<string>>
 */
function ids_for(array $routes): array
{
    return array_map(fn (Route $route): array => array_map(fn (int $index): string => "{$route->id}-{$index}", array_keys($route->movers)), $routes);
}

it('opens each phase for half a cycle less the clearance, from its place\'s offset', function (): void {
    $signals = new Signals(30.0, 3.0, [[10.0, 0.0, 15.0]]);

    expect($signals->green())->toBe(12.0)
        // Phase 0 is green from 0 to 12, phase 1 from 15 to 27: a crossing taking 4 s fits from 0 to 8 or 15 to 23.
        ->and($signals->allows(0, 0.0, 8.0, 4.0))->toBeTrue()
        ->and($signals->allows(0, 0.0, 8.5, 4.0))->toBeFalse()
        ->and($signals->nextGo(0, 0.0, 8.5, 4.0))->toBe(30.0)
        ->and($signals->nextGo(1, 0.0, 2.0, 4.0))->toBe(15.0)
        ->and($signals->nextGo(1, 0.0, 16.0, 4.0))->toBe(16.0)
        ->and($signals->nextGo(0, 0.0, 0.0, 13.0))->toBeNull()
        // The nearest wave point gives a place its offset; none is near nothing.
        ->and($signals->offsetAt(9.0, 1.0))->toBe(15.0)
        ->and(new Signals()->offsetAt(9.0, 1.0))->toBe(0.0)
        ->and(fn (): Signals => new Signals(30.0, 15.0))->toThrow(InvalidArgumentException::class, 'clearance');
});

it('tells where a mover is at any time: moving, standing where a move left it, or out of sight waiting to come in', function (): void {
    $timeline = new Timeline('walker', 'walk', 60.0, [
        new Motion(10.0, 0.0, [0.0, 0.0], [0.0, 0.0]),
        new Motion(10.0, 20.0, [0.0, 0.0], [0.0, 20.0]),
        new Motion(30.0, 0.0, [0.0, 20.0], [0.0, 0.0], hidden: true),
        new Motion(55.0, 10.0, [5.0, 0.0], [5.0, 10.0], Motion::Slow),
    ], [new Turn(10.0, 0.0, 0.0), new Turn(20.0, 2.0, 90.0)], 1.0);

    expect($timeline->at(15.0))->toMatchArray(['x' => 0.0, 'z' => 5.0, 'hidden' => false])
        // The jump at the end of the walk wins over the walk that ended with it: it waits out of sight.
        ->and($timeline->at(40.0))->toMatchArray(['x' => 0.0, 'z' => 0.0, 'hidden' => true])
        // A move begun near the repeat's end runs on into the next one, slowing as it goes.
        ->and($timeline->at(62.0)['z'])->toEqualWithDelta(10.0 * Motion::eased(Motion::Slow, 0.7), 1e-9)
        ->and($timeline->at(5.0))->toMatchArray(['x' => 5.0, 'z' => 10.0, 'hidden' => false])
        ->and($timeline->yaw(21.0))->toEqualWithDelta(45.0, 1e-9)
        ->and($timeline->yaw(25.0))->toBe(90.0)
        ->and(Motion::eased(Motion::PullAway, 0.5))->toBe(0.125)
        ->and(Motion::eased(Motion::Steady, 0.5))->toBe(0.5);
});

it('stops a car before a crossing on its red, waits for its green and pulls away, never inside the crossing on red', function (): void {
    // The crossing's green comes half a cycle late, so a car let in at the start of the repeat meets its red.
    $routes = crossroads();
    $signals = new Signals(30.0, 3.0, [[2.0, 6.0, 15.0]]);
    $traffic = Traffic::plan($routes, ids_for($routes), $signals, traffic_rules());
    [[$from, $to, $offset]] = Traffic::conflicts($routes['lane'], $routes, $signals, traffic_rules());
    $stopped = false;
    foreach (['lane-0', 'lane-1'] as $car) {
        $timeline = $traffic->timeline($car);
        foreach ($timeline->motions as $index => $motion) {
            if ($motion->ease === Motion::Slow) {
                // It slows from its speed to a stop at the stop line, then pulls away from the same spot later.
                $next = $timeline->motions[$index + 1];
                $stopped = true;
                expect($next->ease)->toBe(Motion::PullAway)
                    ->and($next->from)->toBe($motion->to)
                    ->and($next->start)->toBeGreaterThanOrEqual($motion->start + $motion->duration)
                    ->and($signals->allows(0, $offset, $next->start, Traffic::fromRest($to - $from + 3.9 + 1.2, 6.0, 5.0)))->toBeTrue();
            }
        }
        for ($time = 0.0; $time < 120.0; $time += 0.1) {
            $at = $timeline->at($time);
            // Its body (3.9 m long) never overlaps the crossing (40 m is z = 0 along the lane) outside its green.
            if (! $at['hidden'] && abs($at['z'] + 40.0 - ($from + $to) / 2) < ($to - $from) / 2 + 1.95) {
                expect(fmod($time - $offset + 30.0, 30.0))->toBeLessThan(12.0 + 0.11);
            }
        }
    }

    expect($offset)->toBe(15.0)
        ->and($stopped)->toBeTrue();
});

it('times people into their crossing\'s green so they never stop, and spreads them out', function (): void {
    $routes = crossroads();
    $signals = new Signals;
    $traffic = Traffic::plan($routes, ids_for($routes), $signals, traffic_rules());
    [[$from, $to, $phase]] = Traffic::crossings($routes['walk'], $routes, $signals, traffic_rules());
    $ins = [];
    foreach (['walk-0', 'walk-1', 'walk-2'] as $walker) {
        $timeline = $traffic->timeline($walker);
        $walks = array_values(array_filter($timeline->motions, fn (Motion $motion): bool => ! $motion->jumps()));

        expect(array_unique(array_map(fn (Motion $motion): string => $motion->ease, $walks)))->toBe([Motion::Steady])
            ->and($phase)->toBe(1);
        foreach ($walks as $walk) {
            $ins[] = $walk->start;
            expect($signals->allows(1, 0.0, $walk->start + $from / $timeline->speed, ($to - $from) / $timeline->speed))->toBeTrue();
        }
    }
    sort($ins);
    for ($index = 1; $index < count($ins); $index++) {
        expect($ins[$index] - $ins[$index - 1])->toBeGreaterThanOrEqual(2.0 - 1e-9);
    }
});

it('brings everyone in and takes them out off the map, then back where they came in, out of sight', function (): void {
    $routes = crossroads();
    $traffic = Traffic::plan($routes, ids_for($routes), new Signals, traffic_rules());
    foreach ($traffic->timelines as $timeline) {
        $route = $routes[$timeline->route];
        $jumps = array_values(array_filter($timeline->motions, fn (Motion $motion): bool => $motion->jumps()));

        expect($jumps)->not->toBeEmpty();
        foreach ($jumps as $jump) {
            // Each time through starts at the way's first point in sight, and ends with a jump back to it, hidden.
            expect($jump->to)->toBe($route->points[0])
                ->and($jump->hidden ? $jump->from : $jump->to)->toBe($jump->hidden ? $route->points[$route->legs()] : $route->points[0]);
        }
    }
});

it('keeps the cars in a lane apart, bumper to bumper, whatever the signals do', function (): void {
    $routes = ['lane' => new Route('lane', [PropKind::Car, PropKind::Van, PropKind::Car, PropKind::Car], [[2.0, -40.0], [2.0, 40.0]], 5.0)] + crossroads(walkers: 4);
    $traffic = Traffic::plan($routes, ids_for($routes), new Signals, traffic_rules());
    for ($time = 0.0; $time < 120.0; $time += 0.1) {
        $seen = array_values(array_filter(array_map(fn (string $id): array => $traffic->timeline($id)->at($time), ['lane-0', 'lane-1', 'lane-2', 'lane-3']), fn (array $at): bool => ! $at['hidden']));
        foreach ($seen as $index => $here) {
            foreach (array_slice($seen, $index + 1) as $there) {
                expect(abs($here['z'] - $there['z']))->toBeGreaterThanOrEqual((3.9 + 3.9) / 2 + 2.5 - 0.6);
            }
        }
    }
});

it('keeps walkers off a spot while another way\'s walkers are on it', function (): void {
    $routes = [
        'east' => new Route('east', array_fill(0, 4, PropKind::Person), [[-20.0, 0.0], [20.0, 0.0]], 1.0),
        'north' => new Route('north', array_fill(0, 4, PropKind::Person), [[0.0, -20.0], [0.0, 20.0]], 1.2),
    ];
    $traffic = Traffic::plan($routes, ids_for($routes), new Signals, traffic_rules());
    for ($time = 0.0; $time < 120.0; $time += 0.1) {
        foreach (array_keys($routes['east']->movers) as $east) {
            foreach (array_keys($routes['north']->movers) as $north) {
                $here = $traffic->timeline("east-{$east}")->at($time);
                $there = $traffic->timeline("north-{$north}")->at($time);
                if (! $here['hidden'] && ! $there['hidden']) {
                    expect(hypot($here['x'] - $there['x'], $here['z'] - $there['z']))->toBeGreaterThan(0.6);
                }
            }
        }
    }
});

it('refuses timing it can\'t keep', function (): void {
    $bent = ['lane' => new Route('lane', [PropKind::Car], [[0.0, -30.0], [0.0, 0.0], [30.0, 0.0]], 5.0)];
    $twin = [
        'up' => new Route('up', [PropKind::Car], [[0.0, -30.0], [0.0, 30.0]], 5.0),
        'down' => new Route('down', [PropKind::Car], [[1.0, 30.0], [1.0, -30.0]], 5.0),
    ];
    $slow = crossroads(walkers: 1, walk: 0.3);

    expect(fn (): Traffic => Traffic::plan($bent, ids_for($bent), new Signals, traffic_rules()))->toThrow(InvalidArgumentException::class, 'straight through')
        ->and(fn (): Traffic => Traffic::plan($twin, ids_for($twin), new Signals, traffic_rules()))->toThrow(InvalidArgumentException::class, 'lanes of one way that meet')
        ->and(fn (): Traffic => Traffic::plan($slow, ids_for($slow), new Signals, traffic_rules(0.0)))->toThrow(InvalidArgumentException::class, 'while its lanes wait')
        ->and(fn (): Traffic => Traffic::plan($slow, ids_for($slow), new Signals(cycle: 50.0), traffic_rules()))->toThrow(InvalidArgumentException::class, 'whole number of signal cycles')
        ->and(fn (): TrafficRules => new TrafficRules([], repeat: 100.0, tick: 30.0))->toThrow(InvalidArgumentException::class, 'whole number of clock ticks')
        ->and(fn (): Traffic => Traffic::plan($slow, ['lane' => ['a'], 'walk' => []], new Signals, traffic_rules()))->toThrow(InvalidArgumentException::class, 'an id for each');
});
