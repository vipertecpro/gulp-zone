<?php

declare(strict_types=1);

namespace App\Game;

use Closure;
use InvalidArgumentException;
use JsonException;

/**
 * Reads a level file (resources/levels/<id>.json) into a Level, checking it
 * as it goes, so a typo in a file fails the tests instead of a round.
 *
 * - `base`: another level's id. The hole's sizes, the camera and each
 *   kind's size, points and tier come from it unless the file gives its
 *   own, so every district shares Sunset Square's kinds and ladder.
 * - `props.<kind>`: where things stand, in any of four shapes, laid out
 *   in this order (ids run on across them: `cone-0`, `cone-1`, …):
 *   `at` [[x, z, yaw?, tilt?], …] (tilt 90: lying on its side, as a lamp
 *   knocked flat), `line` [{from, to, count, yaw?}],
 *   `ring` [{center, radius, count, start?, face?}] and
 *   `grid` [{center, columns, rows, gap, yaw?}] (see Layout).
 * - `ground`: `roads`, `paths`, `lawns` and `zebras` (crossings) as
 *   [x, z, width, depth], `plazas` as [x, z, radius], and `lines` (road
 *   dashes) in the shapes above.
 * - `routes`: ways people walk and traffic drives through, each with an
 *   `id`, its `movers` (`{kind: count}`, coming in in that order: people,
 *   or cars, vans, scooters and the bus), a `speed` (m/s) and its `path`
 *   [[x, z], …] from where they come in to where they leave, both at
 *   least `OffMap` metres off the map (a vehicle's path is one straight
 *   lane). Its movers are things of their kinds like any other, ids running
 *   on after the ones standing, each starting where its timing has it
 *   (Traffic).
 * - `signals` (optional): the junctions' `cycle` and `clear` seconds and
 *   their `waves` [[x, z, offset], …] (see Signals).
 * - `goal` (a level on the Levels path): `type` eat, size or landmark,
 *   with `share`, `size` or `landmark`, its `seconds`, and the second and
 *   third stars' `two` and `three` (see Goal). `seconds`, the round's
 *   length in Timed, defaults to the goal's. `tip`: a line for the goal
 *   card of the first levels. `about` and `totals` are for people reading
 *   the file (the tests check the totals).
 */
final readonly class LevelLoader
{
    /** How far off the map a route's movers come in and leave, metres at least: out of the hole's reach. */
    public const float OffMap = 4.0;

    /**
     * @param  (Closure(string, Closure(): Traffic): Traffic)|null  $remember  keeps a level's timing once worked out, by a key that changes with its routes, signals and rules
     */
    public function __construct(private string $directory, private float $fitRatio, private TrafficRules $traffic, private ?Closure $remember = null) {}

    /** @throws InvalidArgumentException when the file is missing or malformed */
    public function load(string $id): Level
    {
        $data = $this->raw($id);
        if (is_string($data['base'] ?? null)) {
            $data = $this->inherit($data, $this->raw($data['base']));
        }

        return $this->fromArray($data);
    }

    /**
     * A level file's object as it is written, before anything is checked.
     *
     * @return array<mixed>
     */
    private function raw(string $id): array
    {
        $path = $this->directory.'/'.$id.'.json';
        if (! is_file($path)) {
            throw new InvalidArgumentException("No level file at {$path}.");
        }
        try {
            $data = json_decode((string) file_get_contents($path), true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidArgumentException("{$path} is not valid JSON: {$exception->getMessage()}", previous: $exception);
        }
        if (! is_array($data)) {
            throw new InvalidArgumentException("{$path} must hold an object.");
        }

        return $data;
    }

    /**
     * A district's file with what it leaves to its base filled in: the
     * hole's sizes, the camera, and each kind's size, points and tier.
     *
     * @param  array<mixed>  $data
     * @param  array<mixed>  $base
     * @return array<mixed>
     */
    private function inherit(array $data, array $base): array
    {
        $hole = is_array($data['hole'] ?? null) ? $data['hole'] : [];
        $baseHole = is_array($base['hole'] ?? null) ? $base['hole'] : [];
        $hole['tiers'] ??= $baseHole['tiers'] ?? null;
        $data['hole'] = $hole;
        $data['camera'] ??= $base['camera'] ?? null;
        $data['stars'] ??= $base['stars'] ?? null;
        $baseProps = is_array($base['props'] ?? null) ? $base['props'] : [];
        $props = is_array($data['props'] ?? null) ? $data['props'] : [];
        foreach ($props as $kind => $prop) {
            $inherited = is_array($baseProps[$kind] ?? null) ? $baseProps[$kind] : [];
            if (is_array($prop)) {
                foreach (['size', 'points', 'tier'] as $key) {
                    $prop[$key] ??= $inherited[$key] ?? null;
                }
                $props[$kind] = $prop;
            }
        }
        $data['props'] = $props;

        return $data;
    }

    /** @param  array<mixed>  $data */
    public function fromArray(array $data): Level
    {
        $hole = $this->array($data, 'hole');
        $tiers = [];
        foreach ($this->array($hole, 'tiers') as $tier) {
            $tier = $this->asArray($tier, 'hole.tiers[]');
            $tiers[] = new Tier(
                number: $this->int($tier, 'tier'),
                radius: $this->float($tier, 'radius'),
                growsAt: $this->int($tier, 'grows_at'),
                cameraDistance: $this->float($tier, 'camera'),
                speed: $this->float($tier, 'speed'),
            );
        }
        if ($tiers === []) {
            throw new InvalidArgumentException('hole.tiers must list at least one tier.');
        }
        $ladder = new TierLadder($tiers, $this->fitRatio);

        $types = [];
        $placements = [];
        foreach ($this->array($data, 'props') as $key => $prop) {
            $kind = PropKind::tryFrom((string) $key) ?? throw new InvalidArgumentException("Unknown prop kind '{$key}'.");
            $prop = $this->asArray($prop, "props.{$key}");
            $types[$kind->value] = new PropType($kind, $this->float($prop, 'size'), $this->int($prop, 'points'), $this->int($prop, 'tier'));
            $tilts = $this->tilts($prop, "props.{$key}");
            foreach ($this->points($prop, "props.{$key}") as $index => [$x, $z, $yaw]) {
                $placements[] = new Placement($kind->value.'-'.$index, $kind, $x, $z, $yaw, $tilts[$index] ?? 0.0);
            }
        }

        $map = $this->array($data, 'map');
        $width = $this->float($map, 0);
        $depth = $this->float($map, 1);
        $counts = array_count_values(array_map(fn (Placement $placement): string => $placement->kind->value, $placements));
        $signals = isset($data['signals']) ? $this->signals($this->array($data, 'signals')) : new Signals;
        [$routes, $movers, $traffic] = $this->routes($data, $types, $counts, $width, $depth, $signals);
        $placements = [...$placements, ...$movers];

        $start = $this->array($hole, 'start');
        $camera = $this->array($data, 'camera');
        $stars = $this->array($data, 'stars');
        $goal = isset($data['goal']) ? $this->goal($this->array($data, 'goal'), $ladder, $types) : null;

        return new Level(
            id: $this->string($data, 'id'),
            name: $this->string($data, 'name'),
            seconds: isset($data['seconds']) || ! $goal instanceof Goal ? $this->int($data, 'seconds') : $goal->seconds,
            width: $width,
            depth: $depth,
            holeStart: [$this->float($start, 0), $this->float($start, 1)],
            ladder: $ladder,
            cameraAngle: $this->float($camera, 'angle'),
            cameraFov: $this->float($camera, 'fov'),
            oneStarShare: $this->float($stars, 'one'),
            twoStarShare: $this->float($stars, 'two'),
            thirdStarKind: PropKind::ClockTower,
            types: $types,
            placements: $placements,
            ground: isset($data['ground']) ? $this->ground($this->array($data, 'ground')) : new Ground,
            goal: $goal,
            tip: is_string($data['tip'] ?? null) && $data['tip'] !== '' ? $data['tip'] : null,
            routes: $routes,
            signals: $signals,
            traffic: $traffic,
        );
    }

    /**
     * A level's routes, the things that go through on them and their timing,
     * each kind's ids running on from `$counts`, the ones standing.
     *
     * @param  array<mixed>  $data
     * @param  array<string, PropType>  $types
     * @param  array<string, int>  $counts  by kind value
     * @return array{0: array<string, Route>, 1: list<Placement>, 2: Traffic|null}
     */
    private function routes(array $data, array $types, array $counts, float $width, float $depth, Signals $signals): array
    {
        $routes = [];
        $ids = [];
        foreach ($this->listOf($data, 'routes') as $index => $spec) {
            $spec = $this->asArray($spec, "routes[{$index}]");
            $id = $this->string($spec, 'id');
            if (isset($routes[$id])) {
                throw new InvalidArgumentException("Two routes share the id {$id}.");
            }
            $kinds = [];
            foreach ($this->array($spec, 'movers') as $key => $count) {
                $kind = PropKind::tryFrom((string) $key) ?? throw new InvalidArgumentException("routes.{$id}: unknown kind '{$key}'.");
                if (! isset($types[$kind->value])) {
                    throw new InvalidArgumentException("routes.{$id}: the level has no {$kind->value} type.");
                }
                if (! is_int($count) || $count < 1) {
                    throw new InvalidArgumentException("routes.{$id}.movers.{$key} must be a whole number above 0.");
                }
                array_push($kinds, ...array_fill(0, $count, $kind));
            }
            if ($kinds === []) {
                throw new InvalidArgumentException("routes.{$id} needs movers.");
            }
            if (! isset($spec['path'])) {
                throw new InvalidArgumentException("routes.{$id} needs its path: where its movers come in, through to where they leave.");
            }
            $points = array_map(function (mixed $point) use ($id): array {
                [$x, $z] = $this->numbers($point, "routes.{$id}.path[]", 2);

                return [$x, $z];
            }, $this->listOf($spec, 'path'));
            $route = new Route($id, $kinds, $points, $this->float($spec, 'speed'));
            foreach ([$points[0], $points[count($points) - 1]] as [$x, $z]) {
                if (abs($x) < $width / 2 + self::OffMap && abs($z) < $depth / 2 + self::OffMap) {
                    throw new InvalidArgumentException("routes.{$id} must come in and leave at least ".self::OffMap.' m off the map.');
                }
            }
            foreach ($kinds as $kind) {
                $counts[$kind->value] = ($counts[$kind->value] ?? 0) + 1;
                $ids[$id][] = $kind->value.'-'.($counts[$kind->value] - 1);
            }
            $routes[$id] = $route;
        }
        if ($routes === []) {
            return [[], [], null];
        }
        $plan = fn (): Traffic => Traffic::plan($routes, $ids, $signals, $this->traffic);
        $traffic = $this->remember instanceof Closure ? ($this->remember)('gulp-traffic-'.Traffic::Version.'-'.md5(serialize([$routes, $ids, $signals, $this->traffic])), $plan) : $plan();
        $movers = [];
        foreach ($routes as $route) {
            foreach ($ids[$route->id] as $number => $id) {
                $start = $traffic->timeline($id)->at(0.0);
                $movers[] = new Placement($id, $route->movers[$number], round($start['x'], 3), round($start['z'], 3), round(fmod($start['yaw'] + 360.0, 360.0), 2), route: $route->id);
            }
        }

        return [$routes, $movers, $traffic];
    }

    /** @param  array<mixed>  $data */
    private function signals(array $data): Signals
    {
        return new Signals(
            cycle: $this->float($data, 'cycle'),
            clear: $this->float($data, 'clear'),
            waves: array_map(function (mixed $wave): array {
                [$x, $z, $offset] = $this->numbers($wave, 'signals.waves[]', 3);

                return [$x, $z, $offset];
            }, $this->listOf($data, 'waves')),
        );
    }

    /**
     * Every point a kind (or the road dashes) stands at: its `at` list, then
     * its lines, rings and grids, in that order.
     *
     * @param  array<mixed>  $spec
     * @return list<array{0: float, 1: float, 2: float}>
     */
    private function points(array $spec, string $where): array
    {
        $points = [];
        foreach ($this->listOf($spec, 'at') as $index => $at) {
            $at = $this->asArray($at, "{$where}.at[]");
            if (count($at) < 2 || ! is_numeric($at[0] ?? null) || ! is_numeric($at[1] ?? null)) {
                throw new InvalidArgumentException("{$where}.at[{$index}] must be [x, z] or [x, z, yaw].");
            }
            $points[] = [(float) $at[0], (float) $at[1], is_numeric($at[2] ?? null) ? (float) $at[2] : 0.0];
        }
        foreach ($this->listOf($spec, 'line') as $line) {
            $line = $this->asArray($line, "{$where}.line[]");
            $points = [...$points, ...Layout::line($this->pair($line, 'from'), $this->pair($line, 'to'), $this->int($line, 'count'), $this->optionalFloat($line, 'yaw'))];
        }
        foreach ($this->listOf($spec, 'ring') as $ring) {
            $ring = $this->asArray($ring, "{$where}.ring[]");
            $face = $ring['face'] ?? null;
            $points = [...$points, ...Layout::ring(
                $this->pair($ring, 'center'),
                $this->float($ring, 'radius'),
                $this->int($ring, 'count'),
                $this->optionalFloat($ring, 'start'),
                is_string($face) ? $face : $this->optionalFloat($ring, 'face'),
            )];
        }
        foreach ($this->listOf($spec, 'grid') as $grid) {
            $grid = $this->asArray($grid, "{$where}.grid[]");
            $points = [...$points, ...Layout::grid(
                $this->pair($grid, 'center'),
                $this->int($grid, 'columns'),
                $this->int($grid, 'rows'),
                $this->pair($grid, 'gap'),
                $this->optionalFloat($grid, 'yaw'),
            )];
        }

        return $points;
    }

    /**
     * How far each of a kind's `at` points is tipped over, by its index (they
     * come first among its points): an `at` point's fourth number, if any.
     *
     * @param  array<mixed>  $spec
     * @return array<int, float>
     */
    private function tilts(array $spec, string $where): array
    {
        $tilts = [];
        foreach ($this->listOf($spec, 'at') as $index => $at) {
            $at = $this->asArray($at, "{$where}.at[]");
            if (isset($at[3])) {
                $tilts[$index] = is_numeric($at[3]) ? (float) $at[3] : throw new InvalidArgumentException("{$where}.at[{$index}]: its tilt must be a number.");
            }
        }

        return $tilts;
    }

    /** @param  array<mixed>  $data */
    private function ground(array $data): Ground
    {
        return new Ground(
            roads: $this->rects($data, 'roads'),
            paths: $this->rects($data, 'paths'),
            plazas: array_map(function (mixed $plaza): array {
                [$x, $z, $radius] = $this->numbers($plaza, 'ground.plazas[]', 3);

                return [$x, $z, $radius];
            }, $this->listOf($data, 'plazas')),
            lawns: $this->rects($data, 'lawns'),
            lines: isset($data['lines']) ? $this->points($this->array($data, 'lines'), 'ground.lines') : [],
            zebras: $this->rects($data, 'zebras'),
        );
    }

    /**
     * A ground list of [x, z, width, depth] pieces.
     *
     * @param  array<mixed>  $data
     * @return list<array{0: float, 1: float, 2: float, 3: float}>
     */
    private function rects(array $data, string $key): array
    {
        return array_map(function (mixed $rect) use ($key): array {
            [$x, $z, $width, $depth] = $this->numbers($rect, "ground.{$key}[]", 4);

            return [$x, $z, $width, $depth];
        }, $this->listOf($data, $key));
    }

    /**
     * A level's goal, checked against its ladder and kinds: a share between 0
     * and 1, a size the ladder has, a landmark the level holds, and stars that
     * ask more than the goal (a larger share, or more seconds to spare inside
     * the time limit).
     *
     * @param  array<mixed>  $data
     * @param  array<string, PropType>  $types
     */
    private function goal(array $data, TierLadder $ladder, array $types): Goal
    {
        $type = is_string($data['type'] ?? null) ? GoalKind::tryFrom($data['type']) : null;
        if (! $type instanceof GoalKind) {
            throw new InvalidArgumentException('goal.type must be eat, size or landmark.');
        }
        $seconds = $this->int($data, 'seconds');
        $two = $this->float($data, 'two');
        $three = $this->float($data, 'three');
        $goal = match ($type) {
            GoalKind::Eat => new Goal($type, $seconds, $two, $three, share: $this->float($data, 'share')),
            GoalKind::Size => new Goal($type, $seconds, $two, $three, size: $this->int($data, 'size')),
            GoalKind::Landmark => new Goal($type, $seconds, $two, $three, landmark: PropKind::tryFrom(is_string($data['landmark'] ?? null) ? $data['landmark'] : '')
                ?? throw new InvalidArgumentException('goal.landmark must be a kind of thing.')),
        };
        $valid = match ($type) {
            GoalKind::Eat => $goal->share > 0.0 && $goal->share <= $two && $two <= $three && $three <= 1.0,
            GoalKind::Size => $goal->size > 1 && $goal->size <= count($ladder->tiers) && $two < $three && $three < $seconds,
            GoalKind::Landmark => isset($types[$goal->landmark->value ?? '']) && $two < $three && $three < $seconds,
        };
        if (! $valid || $seconds <= 0 || $two <= 0.0) {
            throw new InvalidArgumentException("goal ({$type->value}) asks for something the level cannot give: check its share, size or landmark, and that each star asks more than the last.");
        }

        return $goal;
    }

    /**
     * @param  array<mixed>  $data
     * @return list<mixed>
     */
    private function listOf(array $data, string $key): array
    {
        return isset($data[$key]) ? array_values($this->array($data, $key)) : [];
    }

    /**
     * @param  array<mixed>  $data
     * @return array{0: float, 1: float}
     */
    private function pair(array $data, string $key): array
    {
        [$first, $second] = $this->numbers($data[$key] ?? null, $key, 2);

        return [$first, $second];
    }

    /**
     * Exactly `$count` numbers.
     *
     * @return list<float>
     */
    private function numbers(mixed $value, string $what, int $count): array
    {
        $value = $this->asArray($value, $what);
        $numbers = [];
        foreach ($value as $number) {
            if (is_int($number) || is_float($number)) {
                $numbers[] = (float) $number;
            }
        }
        if (count($numbers) !== $count || count($value) !== $count || ! array_is_list($value)) {
            throw new InvalidArgumentException("{$what} must be {$count} numbers.");
        }

        return $numbers;
    }

    /** @param  array<mixed>  $data */
    private function optionalFloat(array $data, string $key): float
    {
        return isset($data[$key]) ? $this->float($data, $key) : 0.0;
    }

    /**
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    private function array(array $data, string $key): array
    {
        return $this->asArray($data[$key] ?? null, $key);
    }

    /** @return array<mixed> */
    private function asArray(mixed $value, string $what): array
    {
        return is_array($value) ? $value : throw new InvalidArgumentException("{$what} must be a list or an object.");
    }

    /** @param  array<mixed>  $data */
    private function float(array $data, string|int $key): float
    {
        return is_int($data[$key] ?? null) || is_float($data[$key] ?? null) ? (float) $data[$key] : throw new InvalidArgumentException("{$key} must be a number.");
    }

    /** @param  array<mixed>  $data */
    private function int(array $data, string $key): int
    {
        return is_int($data[$key] ?? null) ? $data[$key] : throw new InvalidArgumentException("{$key} must be a whole number.");
    }

    /** @param  array<mixed>  $data */
    private function string(array $data, string $key): string
    {
        return is_string($data[$key] ?? null) && $data[$key] !== '' ? $data[$key] : throw new InvalidArgumentException("{$key} must be a name.");
    }
}
