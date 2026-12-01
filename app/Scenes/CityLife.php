<?php

declare(strict_types=1);

namespace App\Scenes;

use App\Game\Level;
use App\Game\Placement;
use App\Game\PropKind;
use App\Game\Quality;
use App\Game\Route;
use Vipertecpro\Game3d\Scene;

/**
 * The living city: people walking and traffic driving the level's routes
 * for ever, and its fountains running. All of it moves in the engine, with
 * no PHP while it runs.
 *
 * - Every mover has a following kinematic body, on `walking-N` or
 *   `driving-N`, that goes wherever its entity is moved.
 * - At each corner of a route stands a sensor (layer `corner`). As a
 *   person (or a vehicle's carrier) reaches it, its contact rule tweens it
 *   on to the next corner at the route's speed and turns it to face that
 *   way, so round and round it goes. game3d has no looping route of its
 *   own (PLUGIN_ROADMAP G-22); the move's tween takes the mover's id
 *   (`"@other"`), so the next corner's takes over from it.
 * - A person is tweened itself and plays its walk clip as it goes. A car,
 *   van or bus is held by a carrier, a speck under the ground on layer
 *   `carrier`, which the corners turn instead: a long body would reach a
 *   corner's sensor too early. Its wheels roll by game3d's `rig`
 *   (PropModels::place gives it the speed to roll by).
 * - The hole's mouth (HoleRig) turns a mover it can swallow dynamic (a
 *   vehicle let go of its carrier) and drops it in mid-move; one too big
 *   wobbles and carries on.
 * - On low quality only the first `walkers.low` people keep walking; the
 *   rest stop and stand where they are (`thin()`), until the world is put
 *   back (`scene.reset`) or loaded again.
 * - A fountain sprays (a particle effect riding it, so it goes down the
 *   hole with it).
 */
final readonly class CityLife
{
    /** The model of the carriers and the corner sensors: a speck no one sees, under the ground. */
    public const string Mark = 'life-mark';

    public const string Walk = 'walk';

    public const string Idle = 'idle';

    public const string Fall = 'fall';

    /** The size of a carrier's body, metres: a point, as far as the corners are concerned. */
    private const float Speck = 0.05;

    /** How tall a corner sensor is, metres, standing on the carriers' depth: enough to meet them whatever the ground does. */
    private const float CornerHeight = 2.0;

    /**
     * @param  array{walkers: array{most: int, low: int}, walk_pace: float, stride_offset: float, turn: array{walk: float, drive: float}, corner: float, carrier_depth: float, fountain: array<string, mixed>}  $tuning
     */
    public function __construct(private Level $level, private array $tuning) {}

    /** The body layer a placement stands or moves on, at the tier that swallows it. */
    public function layer(Placement $placement, int $tier): string
    {
        if ($placement->route === null) {
            return Layers::fits($tier);
        }

        return $placement->kind->walks() ? Layers::walking($tier) : Layers::driving($tier);
    }

    /** How fast a vehicle drives its route, m/s (null for a person, or anything standing): what its wheels roll by. */
    public function driving(Placement $placement): ?float
    {
        return $placement->route !== null && $placement->kind->drives() ? $this->level->route($placement->route)->speed : null;
    }

    /**
     * The routes' corner sensors, every mover's carrier set off toward its
     * next corner, the people's walk, and the fountains' spray. The movers
     * themselves are placed (PropModels::place) before this.
     */
    public function build(Scene $scene): Scene
    {
        $movers = $this->level->movers();
        if ($movers !== []) {
            $corners = array_sum(array_map(fn (Route $route): int => count($route->points), $this->level->routes));
            $carriers = count($movers) - count($this->level->walkers());
            $scene->primitive(self::Mark, 'sphere', radius: 0.01, lit: false, instances: $carriers + $corners, shadows: false, shared: true);
            foreach ($this->level->routes as $route) {
                $this->corners($scene, $route);
            }
            foreach ($movers as $mover) {
                $this->setOff($scene, $mover);
            }
            foreach ($this->level->walkers() as $index => $walker) {
                $scene->animate($walker->id, self::Walk, loop: true, speed: round($this->level->route($walker->route ?? '')->speed / $this->tuning['walk_pace'], 3), time: round(fmod($index * $this->tuning['stride_offset'], 1.0), 2));
            }
        }
        foreach ($this->level->placementsOf(PropKind::Fountain) as $index => $fountain) {
            $scene->effect('fountain-spray-'.$index, $this->tuning['fountain'] + [
                'entity' => $fountain->id,
                'offset' => [0.0, PropModels::of(PropKind::Fountain)->height(0), 0.0],
                'follow' => true,
            ]);
        }

        return $scene;
    }

    /**
     * Low quality: the people past `walkers.low` stop where they are and
     * stand (their walk's tween taken over, their idle played once), so fewer are
     * animated. Any other quality leaves the city as it is: a world put back
     * or loaded again has everyone walking.
     */
    public function thin(Scene $batch, Quality $quality): Scene
    {
        if ($quality !== Quality::Low) {
            return $batch;
        }
        foreach (array_slice($this->level->walkers(), $this->tuning['walkers']['low']) as $walker) {
            // A tween with nothing to move takes over the walk's own (it has the walker's id), so the walker stops.
            $batch->tween($walker->id, [], $walker->id, report: false)->animate($walker->id, self::Idle, loop: false);
        }

        return $batch;
    }

    /** The carrier's id of a mover. */
    public static function carrier(string $mover): string
    {
        return 'carrier-'.$mover;
    }

    /** The id of a route's `$index`th corner sensor. */
    public static function corner(string $route, int $index): string
    {
        return "corner-{$route}-{$index}";
    }

    /**
     * How far before a corner a mover on this route turns for the next one,
     * metres: the corner's sensor's reach, plus a person's own (a vehicle's
     * carrier is a point).
     */
    public function reach(Route $route): float
    {
        return round($this->tuning['corner'] + ($route->walked() ? max(array_map(fn (PropKind $kind): float => PropModels::of($kind)->footprint(), $route->movers)) : 0.0), 3);
    }

    /** A sensor at each of a route's corners that sends what reaches it (a person, or a vehicle's carrier) on to the next. */
    private function corners(Scene $scene, Route $route): void
    {
        $depth = -$this->tuning['carrier_depth'];
        $turn = $this->tuning['turn'][$route->walked() ? 'walk' : 'drive'];
        $layers = [];
        foreach ($route->movers as $kind) {
            $layers[$route->walked() ? Layers::walking($this->level->ladder->smallestFitting($this->level->type($kind)->size)->number ?? 1) : Layers::Carrier] = true;
        }
        $height = $route->walked() ? 0.0 : $depth;
        foreach ($route->corners($this->reach($route), $turn) as $index => $corner) {
            $id = self::corner($route->id, $index);
            $rule = [
                $this->move('@other', [$corner['to'][0], $height, $corner['to'][1]], $corner['seconds']),
                ['cmd' => 'tween', 'id' => '', 'entity' => '@other', 'to' => ['yaw' => $corner['yaw']], 'duration' => $corner['turn'], 'ease' => 'inOut', 'report' => false],
            ];
            $scene->entity($id, model: self::Mark, position: [$corner['at'][0], $depth, $corner['at'][1]])
                ->body($id, 'cylinder', 'kinematic', [
                    'sensor' => true,
                    'layer' => Layers::Corner,
                    'radius' => $this->tuning['corner'],
                    'height' => self::CornerHeight,
                    'onContact' => array_fill_keys(array_keys($layers), $rule),
                ]);
        }
    }

    /**
     * A mover set off for the end of the leg it starts on: a person itself,
     * a vehicle by a carrier under it, facing its way, that holds it.
     */
    private function setOff(Scene $scene, Placement $mover): void
    {
        $route = $this->level->route($mover->route ?? '');
        $leg = $route->leg($route->at($this->distance($route, $mover))['leg']);
        $seconds = round(hypot($leg['to'][0] - $mover->x, $leg['to'][1] - $mover->z) / $route->speed, 3);
        if ($mover->kind->walks()) {
            $scene->push($this->move($mover->id, [$leg['to'][0], 0.0, $leg['to'][1]], $seconds));

            return;
        }
        $carrier = self::carrier($mover->id);
        $depth = $this->tuning['carrier_depth'];
        $model = PropModels::of($mover->kind);
        $index = array_search($mover, $this->level->placementsOf($mover->kind), true);
        $scene->entity($carrier, model: self::Mark, position: [$mover->x, -$depth, $mover->z], yaw: $mover->yaw)
            ->body($carrier, 'sphere', 'kinematic', ['follow' => true, 'layer' => Layers::Carrier, 'radius' => self::Speck])
            ->attach($mover->id, $carrier, offset: [0.0, round($model->lift($model->variant(is_int($index) ? $index : 0)) + $depth, 3), 0.0])
            ->push($this->move($carrier, [$leg['to'][0], -$depth, $leg['to'][1]], $seconds));
    }

    /** How far round its route a mover starts, metres: its place among the route's movers. */
    private function distance(Route $route, Placement $mover): float
    {
        $place = 0;
        foreach ($this->level->movers() as $other) {
            if ($other === $mover) {
                break;
            }
            $place += $other->route === $route->id ? 1 : 0;
        }

        return $route->length() * $place / count($route->movers);
    }

    /**
     * A mover's straight move to a point at a steady speed, telling PHP
     * nothing. The tween takes the mover's own id, so the next move (or a
     * stop) takes over from it.
     *
     * @param  list<float>  $to
     * @return array<string, mixed>
     */
    private function move(string $mover, array $to, float $seconds): array
    {
        return ['cmd' => 'tween', 'id' => $mover, 'entity' => $mover, 'to' => ['position' => $to], 'duration' => $seconds, 'ease' => 'linear', 'report' => false];
    }
}
