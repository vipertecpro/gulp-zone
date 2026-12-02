<?php

declare(strict_types=1);

namespace App\Scenes;

use App\Game\Level;
use App\Game\Motion;
use App\Game\Placement;
use App\Game\PropKind;
use App\Game\Quality;
use App\Game\Route;
use App\Game\Timeline;
use App\Game\Turn;
use Vipertecpro\Game3d\Scene;

/**
 * The living city: people walking and traffic driving through on the
 * level's routes, timed as it loaded (App\Game\Traffic), and its fountains
 * running. All of it moves in the engine, with no PHP while it runs.
 *
 * - Every mover rides a carrier, a speck under the ground with no body,
 *   and keeps a following kinematic body of its own on `walking-N` or
 *   `driving-N` for the hole's mouth. The carrier's tweens move it: along
 *   its way, slowing to a stop and pulling away at the signals, and at the
 *   far end back under the ground where it came in, to wait out of sight.
 *   A vehicle's wheels roll by game3d's `rig` as it is carried; a scooter
 *   carries a rider standing on it.
 * - The clock: one more speck runs a short track far under the ground, a
 *   tick long, and at its end meets a sensor whose rule hands out the next
 *   tick's moves, each tween waiting its `delay` in the engine, and sets the
 *   clock off again on the next track. game3d runs in fixed steps, so every
 *   tick starts on the same step for every mover: nothing drifts, however
 *   long Home is left. game3d has no repeating route of its own
 *   (PLUGIN_ROADMAP G-22). The first tick's moves go with the scene.
 * - The hole's mouth (HoleRig) turns a mover it can swallow dynamic and
 *   lets it go of its carrier, mid-move; one too big wobbles and carries on.
 * - On low quality whole walking ways stop until no more than
 *   `walkers.low` people walk: let go of their carriers, they stand spread
 *   along their way off the roads, playing idle, until the world is put
 *   back (`scene.reset`) or loaded again.
 * - A fountain sprays (a particle effect riding it, so it goes down the
 *   hole with it).
 */
final readonly class CityLife
{
    /** The model of the carriers, the clock and its sensors: a speck no one sees, under the ground. */
    public const string Mark = 'life-mark';

    public const string Clock = 'life-clock';

    public const string Walk = 'walk';

    public const string Idle = 'idle';

    public const string Fall = 'fall';

    /** How high a scooter's deck is, metres: where its rider stands. */
    private const float Deck = 0.12;

    /** The size of the clock's body, metres: a point, as far as its sensors are concerned. */
    private const float Speck = 0.05;

    /** game3d's world step, seconds: the clock counts in them. */
    private const float Step = 1 / 60;

    /** The clock's track: how long, how deep, how far apart the tracks lie and how far past the map it starts, metres. */
    private const float Track = 10.0;

    private const float TrackDepth = 30.0;

    private const float TrackApart = 4.0;

    private const float TrackAway = 200.0;

    /**
     * The clock waits a tick less this many steps, then runs its track in
     * `Run` steps; at 1.5 m reach, the sensor 9 m along meets it on the
     * fifth, so a tick is a whole number of steps, to the step.
     */
    private const float Lead = 5.5;

    private const int Run = 6;

    private const float TickAt = 9.0;

    private const float TickReach = 1.5;

    /**
     * @param  array{walkers: array{most: int, low: int}, walk_pace: float, stride_offset: float, carrier_depth: float, hidden_depth: float, tick: float, fountain: array<string, mixed>}  $tuning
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

    /**
     * Every mover put on its carrier where its timing starts it, the clock and
     * its sensors, the first tick's moves, the people's walk, and the
     * fountains' spray. The movers themselves are placed (PropModels::place)
     * before this.
     */
    public function build(Scene $scene): Scene
    {
        $movers = $this->level->movers();
        if ($movers !== []) {
            $ticks = $this->ticks();
            $scene->primitive(self::Mark, 'sphere', radius: 0.01, lit: false, instances: count($movers) + 1 + $ticks, shadows: false, shared: true);
            foreach ($movers as $mover) {
                $this->carry($scene, $mover);
            }
            foreach (PropModels::riding($this->level) as $number => $scooter) {
                $this->ride($scene, $scooter, $number);
            }
            foreach ($this->started() as $command) {
                $scene->push($command);
            }
            foreach ($this->tick(0) as $command) {
                $scene->push($command);
            }
            $this->clock($scene, $ticks);
            foreach ($this->level->walkers() as $index => $walker) {
                $speed = $this->level->timeline($walker->id)->speed;
                $scene->animate($walker->id, self::Walk, loop: true, speed: round($speed / $this->tuning['walk_pace'], 3), time: round(fmod($index * $this->tuning['stride_offset'], 1.0), 2));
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
     * Low quality: whole walking ways stop until no more than `walkers.low`
     * people still walk, the last ways first. Each stopped walker lets go of
     * its carrier and stands at its spot along its way (stands()), playing
     * its idle. Any other quality leaves the city as it is: a world put back
     * or loaded again has everyone walking.
     */
    public function thin(Scene $batch, Quality $quality): Scene
    {
        if ($quality !== Quality::Low) {
            return $batch;
        }
        $person = PropModels::of(PropKind::Person);
        $people = $this->level->placementsOf(PropKind::Person);
        foreach ($this->stands() as $id => [$x, $z, $yaw]) {
            $walker = $this->level->placement($id);
            $index = array_search($walker, $people, true);
            $batch->push(['cmd' => 'attach', 'entity' => $id, 'enabled' => false])
                ->tween('', ['position' => [$x, round($person->lift($person->variant(is_int($index) ? $index : 0)), 3), $z], 'yaw' => $yaw], $id, 0.0, ease: 'linear', report: false)
                ->animate($id, self::Idle, loop: false);
        }

        return $batch;
    }

    /**
     * Where low quality stands the people of the ways it stops, by walker:
     * spread along their way where it is in sight on the map, off the roads
     * and clear of the other walking ways, so no one walks into them. A way
     * with too few such spots keeps walking.
     *
     * @return array<string, array{0: float, 1: float, 2: float}>
     */
    public function stands(): array
    {
        $needed = count($this->level->walkers()) - $this->tuning['walkers']['low'];
        $stands = [];
        foreach (array_reverse($this->level->routes) as $route) {
            if (! $route->walked() || count($stands) >= $needed) {
                continue;
            }
            $walkers = array_values(array_filter($this->level->walkers(), fn (Placement $walker): bool => $walker->route === $route->id));
            $spots = $this->spots($route);
            if ($walkers === [] || count($spots) < count($walkers)) {
                continue;
            }
            foreach ($walkers as $index => $walker) {
                $stands[$walker->id] = $spots[intdiv((2 * $index + 1) * count($spots), 2 * count($walkers))];
            }
        }

        return $stands;
    }

    /**
     * Spots along a walking way, every half metre, where someone may stand:
     * on the map a metre in, off every road and a metre and a half from any
     * other walking way.
     *
     * @return list<array{0: float, 1: float, 2: float}>
     */
    private function spots(Route $route): array
    {
        $spots = [];
        for ($along = 0.0; $along <= $route->length(); $along += 0.5) {
            $at = $route->at($along);
            if (abs($at['x']) > $this->level->width / 2 - 1.0 || abs($at['z']) > $this->level->depth / 2 - 1.0) {
                continue;
            }
            foreach ($this->level->ground->roads as [$x, $z, $width, $depth]) {
                if (abs($at['x'] - $x) < $width / 2 + 0.6 && abs($at['z'] - $z) < $depth / 2 + 0.6) {
                    continue 2;
                }
            }
            foreach ($this->level->routes as $other) {
                for ($leg = 0; $other !== $route && $other->walked() && $leg < $other->legs(); $leg++) {
                    if (Route::toSegment([$at['x'], $at['z']], $other->leg($leg)['from'], $other->leg($leg)['to']) < 1.5) {
                        continue 3;
                    }
                }
            }
            $spots[] = [round($at['x'], 3), round($at['z'], 3), round($at['yaw'], 2)];
        }

        return $spots;
    }

    /** The rider's id of a scooter that drives. */
    public static function rider(string $scooter): string
    {
        return 'rider-'.$scooter;
    }

    /** The carrier's id of a mover. */
    public static function carrier(string $mover): string
    {
        return 'carrier-'.$mover;
    }

    /** The id of the clock's sensor at the end of its `$index`th track. */
    public static function tickSensor(int $index): string
    {
        return 'life-tick-'.$index;
    }

    /** How many clock ticks the city's repeat holds. */
    public function ticks(): int
    {
        return (int) round(($this->level->traffic->repeat ?? $this->tuning['tick']) / $this->tuning['tick']);
    }

    /**
     * The moves and turns that start in the `$index`th tick, every mover's,
     * each waiting its delay from the tick's start in the engine.
     *
     * @return list<array<string, mixed>>
     */
    public function tick(int $index): array
    {
        $from = $index * $this->tuning['tick'];
        $to = $from + $this->tuning['tick'];
        $commands = [];
        foreach ($this->level->movers() as $mover) {
            $timeline = $this->level->timeline($mover->id);
            $carrier = self::carrier($mover->id);
            foreach ($timeline->motions as $motion) {
                if ($motion->start >= $from && $motion->start < $to) {
                    $commands[] = $this->move($carrier, $motion, $motion->start - $from);
                }
            }
            foreach ($timeline->turns as $turn) {
                if ($turn->start >= $from && $turn->start < $to) {
                    $commands[] = $this->turn($carrier, $turn, $turn->start - $from);
                }
            }
        }

        return $commands;
    }

    /**
     * What is already under way as the city starts: the rest of each move
     * and turn begun in the repeat before, which the last tick would have
     * handed out.
     *
     * @return list<array<string, mixed>>
     */
    public function started(): array
    {
        $commands = [];
        foreach ($this->level->movers() as $mover) {
            $timeline = $this->level->timeline($mover->id);
            $carrier = self::carrier($mover->id);
            foreach ($timeline->motions as $motion) {
                $elapsed = $timeline->repeat - $motion->start;
                if ($motion->start + $motion->duration > $timeline->repeat && $elapsed < $motion->duration) {
                    $commands[] = $this->move($carrier, new Motion(0.0, $motion->duration - $elapsed, $motion->at($elapsed), $motion->to, Motion::Steady, $motion->hidden), 0.0);
                }
            }
            foreach ($timeline->turns as $turn) {
                $elapsed = $timeline->repeat - $turn->start;
                if ($turn->start + $turn->duration > $timeline->repeat && $elapsed < $turn->duration) {
                    $commands[] = $this->turn($carrier, new Turn(0.0, $turn->duration - $elapsed, $turn->yaw), 0.0);
                }
            }
        }

        return $commands;
    }

    /**
     * A mover put on its carrier, where its timing has it as the city
     * starts, facing its way: under the ground if it is waiting to come in.
     */
    private function carry(Scene $scene, Placement $mover): void
    {
        $start = $this->level->timeline($mover->id)->at(0.0);
        $model = PropModels::of($mover->kind);
        $index = array_search($mover, $this->level->placementsOf($mover->kind), true);
        $carrier = self::carrier($mover->id);
        $scene->entity($carrier, model: self::Mark, position: [round($start['x'], 3), $this->depth($start['hidden']), round($start['z'], 3)], yaw: round($start['yaw'], 2))
            ->attach($mover->id, $carrier, offset: [0.0, round($model->lift($model->variant(is_int($index) ? $index : 0)) + $this->tuning['carrier_depth'], 3), 0.0]);
    }

    /**
     * A person standing on a scooter that drives, held by it and playing its
     * idle, painted and sized as the people after the city's own. Its body is
     * a sensor only the shaft's bottom notices: it goes down the hole with
     * its scooter, and is taken away at the bottom when the scooter is.
     * A held thing takes its holder's scale, so its own is divided by it.
     */
    private function ride(Scene $scene, Placement $scooter, int $number): void
    {
        $person = PropModels::of(PropKind::Person);
        $model = PropModels::of(PropKind::Scooter);
        $index = count($this->level->placementsOf(PropKind::Person)) + $number;
        $variant = $person->variant($index);
        $scooterIndex = array_search($scooter, $this->level->placementsOf(PropKind::Scooter), true);
        $scale = $model->scale($model->variant(is_int($scooterIndex) ? $scooterIndex : 0));
        $id = self::rider($scooter->id);
        $scene->entity($id, model: $person->id($variant), position: [$scooter->x, self::Deck, $scooter->z], paint: $person->paint($index), scale: round($person->scale($variant) / $scale, 4))
            ->body($id, 'sphere', 'kinematic', ['follow' => true, 'sensor' => true, 'layer' => Layers::Rider, 'radius' => 0.2])
            ->attach($id, $scooter->id, offset: [0.0, round(self::Deck / $scale, 4), 0.0])
            ->animate($id, self::Idle, loop: true);
    }

    /**
     * The clock: a speck on the first of `$ticks` short tracks far under
     * the ground, set off along it to meet its sensor a tick from now, and a
     * sensor at the end of each track that hands out the next tick's moves
     * and sets the clock off on the next track.
     */
    private function clock(Scene $scene, int $ticks): void
    {
        $scene->entity(self::Clock, model: self::Mark, position: $this->trackStart(0))
            ->body(self::Clock, 'sphere', 'kinematic', ['follow' => true, 'layer' => Layers::Clock, 'radius' => self::Speck])
            ->push($this->run(0));
        for ($index = 0; $index < $ticks; $index++) {
            $next = ($index + 1) % $ticks;
            [$x, $y, $z] = $this->trackStart($index);
            $id = self::tickSensor($index);
            $scene->entity($id, model: self::Mark, position: [$x + self::TickAt, $y, $z])
                ->body($id, 'cylinder', 'kinematic', [
                    'sensor' => true,
                    'layer' => Layers::Tick,
                    'radius' => self::TickReach,
                    'height' => 2.0,
                    'onContact' => [Layers::Clock => [
                        ['cmd' => 'tween', 'id' => '', 'entity' => self::Clock, 'to' => ['position' => $this->trackStart($next)], 'duration' => 0.0, 'delay' => 0.0, 'ease' => 'linear', 'report' => false],
                        $this->run($next),
                        ...$this->tick($next),
                    ]],
                ]);
        }
    }

    /**
     * The clock's run along a track: it waits out the tick, less its run,
     * then covers the track in `Run` steps.
     *
     * @return array<string, mixed>
     */
    private function run(int $track): array
    {
        [$x, $y, $z] = $this->trackStart($track);
        $wait = (round($this->tuning['tick'] / self::Step) - self::Lead) * self::Step;

        return ['cmd' => 'tween', 'id' => self::Clock, 'entity' => self::Clock, 'to' => ['position' => [$x + self::Track, $y, $z]], 'duration' => round(self::Run * self::Step, 6), 'delay' => round($wait, 6), 'ease' => 'linear', 'report' => false];
    }

    /**
     * Where the clock's `$track`th track starts: far past the map, deep under it.
     *
     * @return array{0: float, 1: float, 2: float}
     */
    private function trackStart(int $track): array
    {
        return [-round($this->level->width / 2 + self::TrackAway, 3), -self::TrackDepth, $track * self::TrackApart];
    }

    /** How deep a carrier runs: just under the ground, or out of sight while it waits. */
    private function depth(bool $hidden): float
    {
        return -($hidden ? $this->tuning['hidden_depth'] : $this->tuning['carrier_depth']);
    }

    /**
     * A carrier's move as a tween waiting `$delay` seconds, telling PHP nothing.
     *
     * @return array<string, mixed>
     */
    private function move(string $carrier, Motion $motion, float $delay): array
    {
        return ['cmd' => 'tween', 'id' => '', 'entity' => $carrier, 'to' => ['position' => [round($motion->to[0], 3), $this->depth($motion->hidden), round($motion->to[1], 3)]], 'duration' => round($motion->duration, 4), 'delay' => round($delay, 4), 'ease' => $motion->ease, 'report' => false];
    }

    /**
     * A carrier's turn as a tween waiting `$delay` seconds.
     *
     * @return array<string, mixed>
     */
    private function turn(string $carrier, Turn $turn, float $delay): array
    {
        return ['cmd' => 'tween', 'id' => '', 'entity' => $carrier, 'to' => ['yaw' => $turn->yaw], 'duration' => round($turn->duration, 4), 'delay' => round($delay, 4), 'ease' => 'inOut', 'report' => false];
    }

    /** A timeline's mover, for the tests. */
    public function timeline(string $mover): Timeline
    {
        return $this->level->timeline($mover);
    }
}
