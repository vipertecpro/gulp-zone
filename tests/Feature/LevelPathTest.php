<?php

declare(strict_types=1);

use App\Game\Campaign;
use App\Game\GoalKind;
use App\Game\Level;
use App\Game\LevelLoader;
use App\Game\Placement;
use App\Game\PropKind;
use App\Scenes\StandIns;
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
        'sunset-square' => ['number' => 5, 'name' => 'Sunset Square', 'map' => [56, 56], 'seconds' => 250, 'size' => 5, 'two' => 20, 'three' => 90,
            'contents' => ['cone' => 12, 'bollard' => 16, 'hydrant' => 6, 'person' => 30, 'bin' => 8, 'mailbox' => 4, 'planter' => 8, 'lamp' => 15, 'scooter' => 6, 'bench' => 10,
                'tree' => 16, 'food_cart' => 3, 'bus_shelter' => 1, 'car' => 12, 'fountain' => 1, 'van' => 3, 'shop' => 7, 'bus' => 1, 'clock_tower' => 1]],
    ];
}

/**
 * A thing's outline on the ground: the convex hull of its stand-in's shapes
 * (boxes as rectangles, round shapes as the octagon round them), turned by
 * its yaw and grown by `$margin` metres, in world x and z.
 *
 * @return list<array{0: float, 1: float}>
 */
function outline(Placement $placement, float $margin = 0.0): array
{
    $look = StandIns::look($placement->kind);
    $points = [];
    foreach ([$look->main, ...array_values($look->parts), ...$look->body ?? []] as $shape) {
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
    $yaw = deg2rad($placement->yaw);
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
