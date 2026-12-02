<?php

declare(strict_types=1);

use App\Game\Combo;
use App\Game\Level;
use App\Game\LevelLoader;
use App\Game\Placement;
use App\Game\PropKind;
use App\Game\Round;
use App\Game\Stars;
use App\Game\TrafficRules;

it('loads Sunset Square, grown to 96 m with a ring of roads: 204 things and 212,000 base points', function (): void {
    $level = resolve(Level::class);

    expect($level->id)->toBe('sunset-square')
        ->and($level->seconds)->toBe(90)
        ->and([$level->width, $level->depth])->toBe([96.0, 96.0])
        ->and($level->placements)->toHaveCount(204)
        ->and($level->totalBasePoints())->toBe(212000)
        ->and($level->ladder->tiers)->toHaveCount(5)
        ->and($level->placementsOf(PropKind::Person))->toHaveCount(30)
        ->and($level->placementsOf(PropKind::ClockTower))->toHaveCount(1);
});

it('gives every kind the tier the fit rule says, so no level file can promise what the hole cannot swallow', function (): void {
    $level = resolve(Level::class);

    foreach ($level->types as $type) {
        expect($level->ladder->smallestFitting($type->size)?->number)->toBe($type->tier, $type->kind->value);
    }
});

it('keeps every thing standing inside the map', function (): void {
    $level = resolve(Level::class);

    foreach (array_filter($level->placements, fn (Placement $placement): bool => $placement->route === null) as $placement) {
        expect(abs($placement->x))->toBeLessThanOrEqual($level->width / 2)
            ->and(abs($placement->z))->toBeLessThanOrEqual($level->depth / 2);
    }
});

it('gives stars for shares of the city and the third for the clock tower', function (): void {
    $level = resolve(Level::class);
    $shop = $level->type(PropKind::Shop);
    $round = new Round(new Combo(1.2, 5));
    foreach (range(1, 15) as $_) {
        $round = $round->swallow($shop, 0)->round;
    }
    expect(Stars::earned($level, $round))->toBe(1);

    foreach (range(1, 15) as $_) {
        $round = $round->swallow($shop, 0)->round;
    }
    expect(Stars::earned($level, $round))->toBe(2)
        ->and(Stars::earned($level, $round->swallow($level->type(PropKind::ClockTower), 0)->round))->toBe(3)
        ->and(Stars::earned($level, new Round(new Combo(1.2, 5))))->toBe(0);
});

it('refuses a level file with an unknown kind or a bad position', function (): void {
    $loader = new LevelLoader(resource_path('levels'), 0.9, resolve(TrafficRules::class));
    $base = json_decode((string) file_get_contents(resource_path('levels/sunset-square.json')), true, flags: JSON_THROW_ON_ERROR);
    if (! is_array($base) || ! is_array($base['props'] ?? null) || ! is_array($base['props']['cone'] ?? null)) {
        throw new RuntimeException('Sunset Square has no cones to break.');
    }

    $unknown = $base;
    $unknown['props']['rocket'] = ['size' => 1, 'points' => 1, 'tier' => 1, 'at' => [[0, 0]]];
    expect(fn (): Level => $loader->fromArray($unknown))->toThrow(InvalidArgumentException::class, "Unknown prop kind 'rocket'");

    $bad = $base;
    $bad['props'] = ['cone' => ['size' => 0.2, 'points' => 200, 'tier' => 1, 'at' => [['x']]]];
    expect(fn (): Level => $loader->fromArray($bad))->toThrow(InvalidArgumentException::class, 'props.cone.at[0]');

    expect(fn (): Level => $loader->load('nowhere'))->toThrow(InvalidArgumentException::class, 'No level file');
});

it('gives Sunset Square its own goal for the end of the Levels path, apart from Timed\'s 90 seconds', function (): void {
    $level = resolve(Level::class);

    expect($level->seconds)->toBe(90)
        ->and($level->goal?->sentence())->toBe('Grow to size 5')
        ->and($level->goal?->seconds)->toBe(280)
        ->and($level->ground->roads)->toBe([[35.0, 0.0, 8.0, 156.0], [-35.0, 0.0, 8.0, 156.0], [0.0, 35.0, 156.0, 8.0], [0.0, -35.0, 156.0, 8.0]])
        ->and($level->ground->zebras)->toHaveCount(14)
        ->and($level->signals->waves)->toHaveCount(6);
});

it('refuses a goal the level cannot give', function (array $goal, string $why): void {
    $base = json_decode((string) file_get_contents(resource_path('levels/sunset-square.json')), true, flags: JSON_THROW_ON_ERROR);
    if (! is_array($base)) {
        throw new RuntimeException('Sunset Square is not an object.');
    }
    $base['goal'] = $goal;

    expect(fn (): Level => new LevelLoader(resource_path('levels'), 0.9, resolve(TrafficRules::class))->fromArray($base))->toThrow(InvalidArgumentException::class, $why);
})->with([
    'a share over the whole' => [['type' => 'eat', 'share' => 0.5, 'seconds' => 60, 'two' => 0.9, 'three' => 1.2], 'asks for something'],
    'stars asking less than the goal' => [['type' => 'eat', 'share' => 0.5, 'seconds' => 60, 'two' => 0.4, 'three' => 0.9], 'asks for something'],
    'a size past the largest' => [['type' => 'size', 'size' => 6, 'seconds' => 60, 'two' => 10, 'three' => 20], 'asks for something'],
    'more seconds to spare than the clock has' => [['type' => 'size', 'size' => 3, 'seconds' => 60, 'two' => 30, 'three' => 70], 'asks for something'],
    'a landmark the level has not got' => [['type' => 'landmark', 'landmark' => 'rocket', 'seconds' => 60, 'two' => 10, 'three' => 20], 'must be a kind of thing'],
    'a goal of no kind' => [['type' => 'dance', 'seconds' => 60, 'two' => 10, 'three' => 20], 'eat, size or landmark'],
]);

it('lays a district out from its base: Sunset Square\'s kinds and sizes, its own shapes', function (): void {
    $loader = new LevelLoader(resource_path('levels'), 0.9, resolve(TrafficRules::class));
    $level = $loader->load('park-ring');

    expect($level->type(PropKind::Tree)->points)->toBe(1200)
        ->and($level->ladder->tiers)->toHaveCount(5)
        ->and($level->placement('tree-0'))->toEqual(new Placement('tree-0', PropKind::Tree, 7.85, 3.25, 0.0))
        ->and($level->placement('person-0')?->z)->toBe(9.6)
        ->and($level->ground->plazas)->toBe([[0.0, 0.0, 6.6]])
        ->and($level->tip)->toContain('Eat the people first');
});

it('refuses a shape with a bad point', function (): void {
    $base = json_decode((string) file_get_contents(resource_path('levels/sunset-square.json')), true, flags: JSON_THROW_ON_ERROR);
    if (! is_array($base)) {
        throw new RuntimeException('Sunset Square is not an object.');
    }
    $base['props'] = ['cone' => ['size' => 0.2, 'points' => 200, 'tier' => 1, 'ring' => [['center' => [0], 'radius' => 2, 'count' => 4]]]];

    expect(fn (): Level => new LevelLoader(resource_path('levels'), 0.9, resolve(TrafficRules::class))->fromArray($base))->toThrow(InvalidArgumentException::class, 'center must be 2 numbers');
});

it('lays out a level\'s routes: their movers start where their timing has them, ids running on after the ones standing', function (): void {
    $level = resolve(Level::class);
    $plaza = $level->route('plaza-south');
    $movers = array_values(array_filter($level->movers(), fn (Placement $placement): bool => $placement->route === 'plaza-south'));
    $start = $level->timeline($movers[0]->id)->at(0.0);

    expect($movers)->toHaveCount(count($plaza->movers))
        ->and($movers[0]->id)->toBe('person-6')
        ->and([$movers[0]->x, $movers[0]->z])->toBe([round($start['x'], 3), round($start['z'], 3)])
        ->and(count($level->placementsOf(PropKind::Person)))->toBe(30)
        ->and($level->walkers())->toHaveCount(24);
});

it('refuses a route that cannot be laid out', function (array $route, string $why): void {
    $base = json_decode((string) file_get_contents(resource_path('levels/sunset-square.json')), true, flags: JSON_THROW_ON_ERROR);
    if (! is_array($base)) {
        throw new RuntimeException('Sunset Square is not an object.');
    }
    $base['routes'] = [$route, ['id' => 'twin', 'movers' => ['person' => 1], 'speed' => 1, 'path' => [[-60, 44], [60, 44]]]];

    expect(fn (): Level => new LevelLoader(resource_path('levels'), 0.9, resolve(TrafficRules::class))->fromArray($base))->toThrow(InvalidArgumentException::class, $why);
})->with([
    'a kind no one knows' => [['id' => 'a', 'movers' => ['rocket' => 1], 'speed' => 1, 'path' => [[-60, 0], [60, 0]]], "unknown kind 'rocket'"],
    'no movers' => [['id' => 'a', 'movers' => ['person' => 0], 'speed' => 1, 'path' => [[-60, 0], [60, 0]]], 'above 0'],
    'no path' => [['id' => 'a', 'movers' => ['person' => 1], 'speed' => 1], 'needs its path'],
    'a start in sight' => [['id' => 'a', 'movers' => ['person' => 1], 'speed' => 1, 'path' => [[0, 0], [60, 0]]], 'off the map'],
    'a bench on the move' => [['id' => 'a', 'movers' => ['bench' => 1], 'speed' => 1, 'path' => [[-60, 0], [60, 0]]], 'does not move'],
    'two routes with one id' => [['id' => 'twin', 'movers' => ['person' => 1], 'speed' => 1, 'path' => [[-60, 0], [60, 0]]], 'share the id twin'],
]);
