<?php

declare(strict_types=1);

use App\Game\Campaign;
use App\Game\GoalKind;
use App\Game\Level;
use App\Game\LevelLoader;
use App\Game\Placement;
use App\Game\PropKind;
use App\Game\Route;
use App\Scenes\PropModels;
use App\Scenes\Worlds;

/*
| Levels mode's five level files, checked against the design: what each
| district holds (Fable's table, 1 Dec 2026), its map, and its size goal
| and time limit (the scope freeze of 2 Dec: five levels, each "reach
| size N before time runs out", stars for the seconds left; first-pass
| limits from autoplay runs on the emulator), and that each one can be
| played as laid out.
*/

/**
 * The design: map, time limit, the size to reach and the seconds left for
 * two and three stars, and what stands in each district.
 *
 * @return array<string, array{number: int, name: string, map: array{0: int, 1: int}, seconds: int, size: int, two: int, three: int, contents: array<string, int>}>
 */
function design(): array
{
    return [
        'cone-corner' => ['number' => 1, 'name' => 'Cone Corner', 'map' => [24, 24], 'seconds' => 60, 'size' => 2, 'two' => 20, 'three' => 35,
            'contents' => ['cone' => 12, 'bollard' => 8, 'person' => 6, 'bin' => 4]],
        'park-ring' => ['number' => 2, 'name' => 'Park Ring', 'map' => [28, 28], 'seconds' => 50, 'size' => 2, 'two' => 25, 'three' => 35,
            'contents' => ['tree' => 8, 'fountain' => 1, 'person' => 20, 'planter' => 8, 'bench' => 6, 'lamp' => 6]],
        'hydrant-lanes' => ['number' => 3, 'name' => 'Hydrant Lanes', 'map' => [32, 32], 'seconds' => 165, 'size' => 3, 'two' => 20, 'three' => 75,
            'contents' => ['bollard' => 16, 'hydrant' => 6, 'cone' => 12, 'person' => 20, 'lamp' => 10, 'scooter' => 6, 'tree' => 10, 'car' => 4]],
        'old-town-square' => ['number' => 4, 'name' => 'Old Town Square', 'map' => [48, 48], 'seconds' => 270, 'size' => 4, 'two' => 30, 'three' => 90,
            'contents' => ['clock_tower' => 1, 'shop' => 5, 'fountain' => 1, 'car' => 12, 'tree' => 12, 'bench' => 10, 'lamp' => 12, 'planter' => 8, 'person' => 30, 'mailbox' => 4, 'food_cart' => 3]],
        'sunset-square' => ['number' => 5, 'name' => 'Sunset Square', 'map' => [56, 56], 'seconds' => 280, 'size' => 5, 'two' => 45, 'three' => 100,
            'contents' => ['cone' => 12, 'bollard' => 16, 'hydrant' => 6, 'person' => 30, 'bin' => 8, 'mailbox' => 4, 'planter' => 8, 'lamp' => 15, 'scooter' => 6, 'bench' => 10,
                'tree' => 16, 'food_cart' => 3, 'bus_shelter' => 1, 'car' => 12, 'fountain' => 1, 'van' => 3, 'shop' => 7, 'bus' => 1, 'clock_tower' => 1]],
    ];
}

/**
 * A thing's outline on the ground: the convex hull of its model's body and
 * drawn box in every variant (boxes as rectangles, round shapes as the
 * octagon round them), turned by its yaw and grown by `$margin` metres, in
 * world x and z.
 *
 * @return list<array{0: float, 1: float}>
 */
function outline(Placement $placement, float $margin = 0.0): array
{
    $model = PropModels::of($placement->kind);
    $points = [];
    foreach ($model->outline() as $shape) {
        [$x, $z] = [$shape->offset[0] ?? 0.0, $shape->offset[2] ?? 0.0];
        if ($shape->kind === 'box') {
            [$half, $deep] = [($shape->size[0] ?? 1.0) / 2, ($shape->size[2] ?? 1.0) / 2];
            $points[] = [$x - $half, $z - $deep];
            $points[] = [$x + $half, $z - $deep];
            $points[] = [$x + $half, $z + $deep];
            $points[] = [$x - $half, $z + $deep];

            continue;
        }
        $reach = ($shape->radius ?? 0.5) / cos(M_PI / 8);
        foreach (range(0, 7) as $corner) {
            $angle = M_PI / 8 + $corner * M_PI / 4;
            $points[] = [$x + $reach * cos($angle), $z + $reach * sin($angle)];
        }
    }
    usort($points, fn (array $a, array $b): int => [$a[0], $a[1]] <=> [$b[0], $b[1]]);
    $hull = [...hull_chain($points), ...hull_chain(array_reverse($points))];
    $yaw = deg2rad($placement->yaw + $model->yaw);
    $world = [];
    foreach ($hull as [$x, $z]) {
        $length = hypot($x, $z);
        if ($length > 0) {
            [$x, $z] = [$x * (1 + $margin / $length), $z * (1 + $margin / $length)];
        }
        $world[] = [$placement->x + $x * cos($yaw) + $z * sin($yaw), $placement->z - $x * sin($yaw) + $z * cos($yaw)];
    }

    return $world;
}

/**
 * One half of a convex hull (Andrew's monotone chain), its last point left off.
 *
 * @param  list<array{0: float, 1: float}>  $points  sorted
 * @return list<array{0: float, 1: float}>
 */
function hull_chain(array $points): array
{
    $chain = [];
    foreach ($points as $point) {
        while (count($chain) >= 2) {
            [$o, $a] = [$chain[count($chain) - 2], $chain[count($chain) - 1]];
            if (($a[0] - $o[0]) * ($point[1] - $o[1]) - ($a[1] - $o[1]) * ($point[0] - $o[0]) > 0) {
                break;
            }
            array_pop($chain);
        }
        $chain[] = $point;
    }
    array_pop($chain);

    return $chain;
}

/**
 * The span of an outline along an axis: its lowest and highest reach.
 *
 * @param  list<array{0: float, 1: float}>  $outline
 * @param  array{0: float, 1: float}  $axis
 * @return array{0: float, 1: float}
 */
function span_along(array $outline, array $axis): array
{
    [$low, $high] = [INF, -INF];
    foreach ($outline as [$x, $z]) {
        $reach = $x * $axis[0] + $z * $axis[1];
        [$low, $high] = [min($low, $reach), max($high, $reach)];
    }

    return [$low, $high];
}

/**
 * Whether two convex outlines overlap (separating axes).
 *
 * @param  list<array{0: float, 1: float}>  $first
 * @param  list<array{0: float, 1: float}>  $second
 */
function overlapping(array $first, array $second): bool
{
    foreach ([$first, $second] as $shape) {
        foreach ($shape as $index => [$x, $z]) {
            [$nextX, $nextZ] = $shape[($index + 1) % count($shape)];
            $axis = [$z - $nextZ, $nextX - $x];
            [$firstLow, $firstHigh] = span_along($first, $axis);
            [$secondLow, $secondHigh] = span_along($second, $axis);
            if ($firstHigh <= $secondLow || $secondHigh <= $firstLow) {
                return false;
            }
        }
    }

    return true;
}

/** The highest size a hole reaches eating everything that fits as it grows: what the level lets a player become. */
function reachable(Level $level): int
{
    $points = 0;
    $eaten = [];
    do {
        $tier = $level->ladder->at($points);
        $before = count($eaten);
        foreach ($level->placements as $placement) {
            if (! isset($eaten[$placement->id]) && $level->ladder->fits($level->type($placement->kind)->size, $tier)) {
                $eaten[$placement->id] = true;
                $points += $level->type($placement->kind)->points;
            }
        }
    } while (count($eaten) > $before);

    return $level->ladder->at($points)->number;
}

/** @return array<mixed> */
function level_file(string $id): array
{
    $data = json_decode((string) file_get_contents(resource_path("levels/{$id}.json")), true, flags: JSON_THROW_ON_ERROR);

    return is_array($data) ? $data : [];
}

it('puts the five levels on the path in the design\'s order, Sunset Square last', function (): void {
    $campaign = resolve(Campaign::class);

    expect($campaign->levels)->toBe(array_keys(design()))
        ->and($campaign->number('sunset-square'))->toBe(5)
        ->and(config()->string('gulp.level'))->toBe('sunset-square');
});

it('lays out each district as the design says: its contents, map, time limit and size goal', function (string $id): void {
    $design = design()[$id];
    $level = resolve(Worlds::class)->level($id);
    $counts = array_count_values(array_map(fn (Placement $placement): string => $placement->kind->value, $level->placements));
    ksort($counts);
    $contents = $design['contents'];
    ksort($contents);

    expect($level->name)->toBe($design['name'])
        ->and(resolve(Campaign::class)->number($id))->toBe($design['number'])
        ->and($counts)->toBe($contents)
        ->and([$level->width, $level->depth])->toBe([(float) $design['map'][0], (float) $design['map'][1]])
        ->and($level->goal?->kind)->toBe(GoalKind::Size)
        ->and($level->goal?->size)->toBe($design['size'])
        ->and($level->goal?->seconds)->toBe($design['seconds'])
        ->and([$level->goal?->two, $level->goal?->three])->toBe([(float) $design['two'], (float) $design['three']]);
})->with(array_keys(design()));

it('ramps up: each level asks as big a size as the one before, and the path ends at the largest', function (): void {
    $sizes = array_map(fn (string $id): int => resolve(Worlds::class)->level($id)->goal->size ?? 0, array_keys(design()));

    expect($sizes)->toBe([2, 2, 3, 4, 5])
        ->and(end($sizes))->toBe(count(resolve(Level::class)->ladder->tiers));
});

it('adds up the totals each file states', function (string $id): void {
    $level = resolve(Worlds::class)->level($id);
    $totals = level_file($id)['totals'] ?? null;

    expect($totals)->toBe(['props' => count($level->placements), 'base_points' => $level->totalBasePoints()]);
})->with(array_keys(design()));

it('builds every district from the existing kinds, sized and scored as Sunset Square\'s', function (string $id): void {
    $level = resolve(Worlds::class)->level($id);
    $city = resolve(Level::class);

    foreach ($level->types as $kind => $type) {
        expect($type)->toEqual($city->type(PropKind::from($kind)), "{$id}: {$kind}")
            ->and($level->ladder->smallestFitting($type->size)?->number)->toBe($type->tier, "{$id}: {$kind}");
    }
    expect($level->ladder)->toEqual($city->ladder);
})->with(array_keys(design()));

it('keeps every thing inside the map, whole', function (string $id): void {
    $level = resolve(Worlds::class)->level($id);

    foreach ($level->placements as $placement) {
        foreach (outline($placement) as [$x, $z]) {
            expect(abs($x))->toBeLessThanOrEqual($level->width / 2, $placement->id)
                ->and(abs($z))->toBeLessThanOrEqual($level->depth / 2, $placement->id);
        }
    }
})->with(array_keys(design()));

it('stands nothing in anything else, with a hand\'s breadth between them', function (string $id): void {
    $placements = resolve(Worlds::class)->level($id)->placements;
    $outlines = array_map(fn (Placement $placement): array => outline($placement, 0.1), $placements);
    $clashes = [];
    foreach ($placements as $index => $placement) {
        for ($other = $index + 1; $other < count($placements); $other++) {
            if (overlapping($outlines[$index], $outlines[$other])) {
                $clashes[] = "{$placement->id} and {$placements[$other]->id}";
            }
        }
    }

    expect($clashes)->toBe([]);
})->with(array_keys(design()));

it('leaves the hole room to start: nothing within a metre and a half of its mouth', function (string $id): void {
    $level = resolve(Worlds::class)->level($id);
    [$x, $z] = $level->holeStart;

    foreach ($level->placements as $placement) {
        $nearest = min(INF, ...array_map(fn (array $corner): float => hypot($corner[0] - $x, $corner[1] - $z), outline($placement)));
        expect($nearest)->toBeGreaterThan($level->ladder->first()->radius + 1.5, $placement->id);
    }
})->with(array_keys(design()));

it('holds enough smaller things to grow to the size its goal needs', function (string $id): void {
    $level = resolve(Worlds::class)->level($id);
    $goal = $level->goal;
    $needed = match ($goal?->kind) {
        GoalKind::Size => $goal->size,
        GoalKind::Landmark => $goal->landmarkTier($level)?->number,
        default => $level->ladder->smallestFitting(max(0.0, ...array_map(fn (Placement $placement): float => $level->type($placement->kind)->size, $level->placements)))?->number,
    };

    expect($needed)->not->toBeNull()
        ->and(reachable($level))->toBeGreaterThanOrEqual($needed ?? PHP_INT_MAX);
})->with(array_keys(design()));

it('builds each level\'s world whole: no command set aside, and a district opens under night', function (string $id): void {
    $world = resolve(Worlds::class)->world($id);
    $commands = collect($world->toArray());

    expect($world->validate())->toBe([])
        ->and($commands->where('cmd', 'fade')->last())->toMatchArray(['to' => 1.0, 'color' => '#0b0e26'])
        ->and($commands->where('cmd', 'camera.orbit'))->toHaveCount(1);
})->with(array_keys(design()));

it('lays out the same city every time a file is read', function (string $id): void {
    $first = new LevelLoader(resource_path('levels'), 0.9)->load($id);
    $again = new LevelLoader(resource_path('levels'), 0.9)->load($id);

    expect($again->placements)->toEqual($first->placements)
        ->and($again->ground)->toEqual($first->ground);
})->with(array_keys(design()));

/**
 * Where a route's movers are as they go round, every `$step` metres along
 * the line they follow (its corners cut as the engine cuts them), each
 * facing the way it goes: at a corner both the way in and the way out, as
 * it turns there.
 *
 * @return list<array{0: float, 1: float, 2: float}>
 */
function route_poses(Route $route, string $level, float $step = 0.25): array
{
    $path = $route->path(resolve(Worlds::class)->life($level)->reach($route));
    $poses = [];
    foreach ($path as $index => $from) {
        $to = $path[($index + 1) % count($path)];
        $length = hypot($to[0] - $from[0], $to[1] - $from[1]);
        $yaw = Route::heading($from, $to);
        $poses[] = [$from[0], $from[1], Route::heading($path[($index + count($path) - 1) % count($path)], $from)];
        for ($along = 0.0; $along < $length; $along += $step) {
            $poses[] = [$from[0] + ($to[0] - $from[0]) * $along / $length, $from[1] + ($to[1] - $from[1]) * $along / $length, $yaw];
        }
    }

    return $poses;
}

/**
 * The outline of a thing of `$kind` at a pose, grown by `$margin`.
 *
 * @param  array{0: float, 1: float, 2: float}  $pose
 * @return list<array{0: float, 1: float}>
 */
function pose_outline(PropKind $kind, array $pose, float $margin = 0.0): array
{
    return outline(new Placement('probe', $kind, $pose[0], $pose[1], $pose[2]), $margin);
}

/**
 * The kinds that go round a route, once each.
 *
 * @return list<PropKind>
 */
function route_kinds(Route $route): array
{
    return array_values(array_unique($route->movers, SORT_REGULAR));
}

it('keeps every route clear of what stands in the city, with a hand\'s breadth to spare', function (string $id): void {
    $level = resolve(Worlds::class)->level($id);
    $standing = array_values(array_filter($level->placements, fn (Placement $placement): bool => $placement->route === null));
    $outlines = array_map(fn (Placement $placement): array => outline($placement), $standing);
    $clashes = [];
    foreach ($level->routes as $route) {
        foreach (route_kinds($route) as $kind) {
            foreach (route_poses($route, $id) as $pose) {
                $mover = pose_outline($kind, $pose, 0.1);
                foreach ($standing as $index => $placement) {
                    if (hypot($placement->x - $pose[0], $placement->z - $pose[1]) < 12.0 && overlapping($mover, $outlines[$index])) {
                        $clashes["{$route->id} and {$placement->id}"] = true;
                    }
                }
            }
        }
    }

    expect(array_keys($clashes))->toBe([]);
})->with(array_keys(design()));

it('keeps every route inside the map and clear of the hole\'s start', function (string $id): void {
    $level = resolve(Worlds::class)->level($id);
    [$holeX, $holeZ] = $level->holeStart;
    $clear = $level->ladder->first()->radius + 1.5;
    foreach ($level->routes as $route) {
        foreach (route_kinds($route) as $kind) {
            foreach (route_poses($route, $id) as $pose) {
                foreach (pose_outline($kind, $pose) as [$x, $z]) {
                    expect(abs($x))->toBeLessThanOrEqual($level->width / 2, $route->id)
                        ->and(abs($z))->toBeLessThanOrEqual($level->depth / 2, $route->id)
                        ->and(hypot($x - $holeX, $z - $holeZ))->toBeGreaterThan($clear, $route->id);
                }
            }
        }
    }
})->with(array_keys(design()));

it('keeps the routes apart, so no mover meets one on another route', function (string $id): void {
    $level = resolve(Worlds::class)->level($id);
    $swept = [];
    foreach ($level->routes as $route) {
        foreach (route_kinds($route) as $kind) {
            foreach (route_poses($route, $id, 0.5) as $pose) {
                $swept[$route->id][] = [$pose, pose_outline($kind, $pose, 0.05)];
            }
        }
    }
    $meetings = [];
    $ids = array_keys($swept);
    foreach ($ids as $first => $one) {
        foreach (array_slice($ids, $first + 1) as $other) {
            foreach ($swept[$one] as [$pose, $outline]) {
                foreach ($swept[$other] as [$near, $shape]) {
                    if (hypot($pose[0] - $near[0], $pose[1] - $near[1]) < 12.0 && overlapping($outline, $shape)) {
                        $meetings["{$one} and {$other}"] = true;
                    }
                }
            }
        }
    }

    expect(array_keys($meetings))->toBe([]);
})->with(array_keys(design()));

it('spaces the movers on a route so they never touch as they go round', function (string $id): void {
    $level = resolve(Worlds::class)->level($id);
    $touching = [];
    foreach ($level->routes as $route) {
        $path = $route->path(resolve(Worlds::class)->life($id)->reach($route));
        $loop = new Route($route->id, $route->movers, $path, $route->speed);
        $count = count($route->movers);
        for ($share = 0.0; $share < 1.0; $share += 0.02) {
            $outlines = [];
            foreach ($route->movers as $index => $kind) {
                $at = $loop->at($loop->length() * ($share + $index / $count));
                $outlines[] = pose_outline($kind, [$at['x'], $at['z'], $at['yaw']], 0.05);
            }
            foreach ($outlines as $index => $outline) {
                if ($count > 1 && overlapping($outline, $outlines[($index + 1) % $count])) {
                    $touching[$route->id] = true;
                }
            }
        }
    }

    expect(array_keys($touching))->toBe([]);
})->with(array_keys(design()));

it('walks no more people than the budget in any city', function (string $id): void {
    expect(count(resolve(Worlds::class)->level($id)->walkers()))->toBeLessThanOrEqual(config()->integer('gulp.life.walkers.most'));
})->with(array_keys(design()));

it('brings every district but the first two to life: people walking, and traffic where there are roads', function (): void {
    $worlds = resolve(Worlds::class);
    $walkers = array_map(fn (string $id): int => count($worlds->level($id)->walkers()), array_keys(design()));
    $traffic = array_map(fn (string $id): int => count($worlds->level($id)->movers()) - count($worlds->level($id)->walkers()), array_keys(design()));

    expect(array_filter($walkers, fn (int $count): bool => $count > 0))->toHaveCount(5)
        ->and($traffic)->toBe([0, 0, 2, 6, 9]);
});
