<?php

declare(strict_types=1);

namespace App\Game;

use InvalidArgumentException;

/**
 * The city's people and traffic, timed: every mover's Timeline over the
 * repeat (TrafficRules), worked out once as a level loads and played by
 * the engine with no PHP while it runs (CityLife).
 *
 * - Everyone goes through: in from off the map, out off the map again,
 *   then back to the start out of sight to wait for its next time.
 * - Vehicles go straight through their lane at its speed. At each place
 *   their lane crosses another way (a junction, a crossing) they keep to
 *   their signal phase's green (Signals): one that would not be clear of
 *   it before its green ends slows to a stop before it, waits for the
 *   next green and pulls away. A vehicle that would close on the one
 *   ahead in its lane comes in a little later instead.
 * - People never wait: each walking way's speed (within its leeway) and
 *   each walker's time in are chosen so they reach every road they cross
 *   while its lanes wait, and walk at least `spacing` seconds apart.
 *
 * Ways of one kind that cross are kept apart by the signals; people on
 * pavements keep to lines of their own, which the level tests check.
 */
final readonly class Traffic
{
    /** Bumped whenever the planning changes, so a timing kept from before is worked out again. */
    public const int Version = 1;

    /** Seconds between the times in that a walker's way is tried at. */
    private const float Grain = 0.1;

    /** How far each step of a walker's speed is eased while looking for one that fits. */
    private const float SpeedStep = 0.02;

    /** Seconds a vehicle comes in later by, each try, to keep its distance. */
    private const float Later = 0.5;

    /** Seconds between the checks of two vehicles' distance in a lane. */
    private const float Sample = 0.1;

    /** @param  array<string, Timeline>  $timelines  by mover id */
    public function __construct(public float $repeat, public array $timelines) {}

    public function timeline(string $mover): Timeline
    {
        return $this->timelines[$mover] ?? throw new InvalidArgumentException("{$mover} goes through no route.");
    }

    /**
     * @param  array<string, Route>  $routes  by id
     * @param  array<string, list<string>>  $movers  each route's mover ids, in its order
     */
    public static function plan(array $routes, array $movers, Signals $signals, TrafficRules $rules): self
    {
        if (fmod($rules->repeat, $signals->cycle) > 1e-6) {
            throw new InvalidArgumentException("The city's repeat ({$rules->repeat} s) must be a whole number of signal cycles ({$signals->cycle} s).");
        }
        $timelines = [];
        $walked = [];
        foreach ([true, false] as $walking) {
            foreach ($routes as $route) {
                if ($route->walked() !== $walking) {
                    continue;
                }
                $ids = $movers[$route->id] ?? [];
                if (count($ids) !== count($route->movers)) {
                    throw new InvalidArgumentException("Route {$route->id} needs an id for each of its movers.");
                }
                if ($walking) {
                    [$planned, $walked[$route->id]] = self::walkers($route, $ids, self::crossings($route, $routes, $signals, $rules), self::meetings($route, $walked, $rules), $signals, $rules);
                    $timelines += $planned;

                    continue;
                }
                $timelines += self::vehicles($route, $ids, self::conflicts($route, $routes, $signals, $rules), $signals, $rules);
            }
        }

        return new self($rules->repeat, $timelines);
    }

    /** Half the widest footprint that goes along a route, metres. */
    public static function halfWidth(Route $route, TrafficRules $rules): float
    {
        return max(array_map(fn (PropKind $kind): float => $rules->footprint($kind)[0] / 2, $route->movers));
    }

    /**
     * Where a walking way crosses lanes: [from, to] metres along it, the
     * phase whose green it walks in (the other way's) and that place's offset.
     *
     * @param  array<string, Route>  $routes
     * @return list<array{0: float, 1: float, 2: int, 3: float}>
     */
    public static function crossings(Route $walk, array $routes, Signals $signals, TrafficRules $rules): array
    {
        $byPhase = [0 => [], 1 => []];
        foreach ($routes as $lane) {
            if ($lane->walked()) {
                continue;
            }
            $reach = self::halfWidth($walk, $rules) + self::halfWidth($lane, $rules) + $rules->margin;
            $lanes = $lane->near($walk, $reach);
            foreach ($walk->near($lane, $reach) as $stretch) {
                // The walker and the lane's traffic must read one signal there, or both would go.
                $here = $walk->at(($stretch[0] + $stretch[1]) / 2);
                [$laneFrom, $laneTo] = self::facing($walk, ($stretch[0] + $stretch[1]) / 2, $lane, $lanes);
                $there = $lane->at(($laneFrom + $laneTo) / 2);
                if ($signals->offsetAt($here['x'], $here['z']) !== $signals->offsetAt($there['x'], $there['z'])) {
                    throw new InvalidArgumentException("Route {$walk->id} crosses {$lane->id} between two waves: put a wave point at the crossing.");
                }
                $byPhase[1 - $lane->phase()][] = $stretch;
            }
        }
        $crossings = [];
        foreach ($byPhase as $phase => $stretches) {
            foreach (Route::joined($stretches, $rules->margin) as [$from, $to]) {
                $middle = $walk->at(($from + $to) / 2);
                $crossings[] = [$from, $to, $phase, $signals->offsetAt($middle['x'], $middle['z'])];
            }
        }
        usort($crossings, fn (array $a, array $b): int => $a[0] <=> $b[0]);
        for ($index = 1; $index < count($crossings); $index++) {
            if ($crossings[$index][0] < $crossings[$index - 1][1]) {
                throw new InvalidArgumentException("Route {$walk->id} crosses lanes of both ways at once: move its crossing off the junction.");
            }
        }

        return $crossings;
    }

    /**
     * Where a walking way meets the ways walked before it, and when their
     * walkers are there: [from, to] metres along this way, and each time
     * span [from, to) (seconds, in the repeat) one of theirs is in the spot.
     *
     * @param  array<string, array{route: Route, speed: float, lap: float, laps: int, times: list<float>}>  $walked
     * @return list<array{0: float, 1: float, 2: list<array{0: float, 1: float}>}>
     */
    private static function meetings(Route $walk, array $walked, TrafficRules $rules): array
    {
        $meetings = [];
        foreach ($walked as $other) {
            $reach = self::halfWidth($walk, $rules) + self::halfWidth($other['route'], $rules) + $rules->margin / 2;
            $theirs = $other['route']->near($walk, $reach);
            foreach ($walk->near($other['route'], $reach) as [$from, $to]) {
                [$otherFrom, $otherTo] = self::facing($walk, ($from + $to) / 2, $other['route'], $theirs);
                $busy = [];
                foreach ($other['times'] as $time) {
                    for ($each = 0; $each < $other['laps']; $each++) {
                        $busy[] = [$time + $each * $other['lap'] + $otherFrom / $other['speed'], $time + $each * $other['lap'] + $otherTo / $other['speed']];
                    }
                }
                $meetings[] = [$from, $to, $busy];
            }
        }

        return $meetings;
    }

    /**
     * Of another way's stretches near this one, the one facing the spot
     * `$along` metres along this way: the nearest to it.
     *
     * @param  non-empty-list<array{0: float, 1: float}>|list<array{0: float, 1: float}>  $stretches
     * @return array{0: float, 1: float}
     */
    private static function facing(Route $way, float $along, Route $other, array $stretches): array
    {
        $spot = $way->at($along);
        $nearest = [0.0, 0.0];
        $distance = INF;
        foreach ($stretches as [$from, $to]) {
            $there = $other->at(($from + $to) / 2);
            $apart = hypot($there['x'] - $spot['x'], $there['z'] - $spot['z']);
            if ($apart < $distance) {
                $distance = $apart;
                $nearest = [$from, $to];
            }
        }

        return $nearest;
    }

    /**
     * Where a lane meets another way (a crossing lane or a walking way):
     * [from, to] metres along its centre line, and that place's offset.
     *
     * @param  array<string, Route>  $routes
     * @return list<array{0: float, 1: float, 2: float}>
     */
    public static function conflicts(Route $lane, array $routes, Signals $signals, TrafficRules $rules): array
    {
        if ($lane->legs() !== 1) {
            throw new InvalidArgumentException("Route {$lane->id}: vehicles go straight through, from one point to another.");
        }
        $stretches = [];
        foreach ($routes as $other) {
            if ($other->id === $lane->id) {
                continue;
            }
            $touch = self::halfWidth($lane, $rules) + self::halfWidth($other, $rules);
            if (! $other->walked() && $other->phase() === $lane->phase()) {
                if ($lane->near($other, $touch) !== []) {
                    throw new InvalidArgumentException("Routes {$lane->id} and {$other->id} are lanes of one way that meet: their signals can't keep them apart.");
                }

                continue;
            }
            array_push($stretches, ...$lane->near($other, $touch + $rules->margin));
        }

        return array_map(function (array $stretch) use ($lane, $signals): array {
            $middle = $lane->at(($stretch[0] + $stretch[1]) / 2);

            return [$stretch[0], $stretch[1], $signals->offsetAt($middle['x'], $middle['z'])];
        }, Route::joined($stretches, 0.0));
    }

    /**
     * A walking way's walkers: the speed nearest its own that lets them
     * cross every road while its lanes wait, and miss the walkers of the ways
     * they meet, and their times in.
     *
     * @param  list<string>  $ids
     * @param  list<array{0: float, 1: float, 2: int, 3: float}>  $crossings
     * @param  list<array{0: float, 1: float, 2: list<array{0: float, 1: float}>}>  $meetings
     * @return array{0: array<string, Timeline>, 1: array{route: Route, speed: float, lap: float, laps: int, times: list<float>}}
     */
    private static function walkers(Route $walk, array $ids, array $crossings, array $meetings, Signals $signals, TrafficRules $rules): array
    {
        $speeds = [$walk->speed];
        for ($step = 1; $step * self::SpeedStep <= $rules->leeway + 1e-9; $step++) {
            $speeds[] = $walk->speed * (1 + $step * self::SpeedStep);
            $speeds[] = $walk->speed * (1 - $step * self::SpeedStep);
        }
        foreach ($speeds as $speed) {
            $laps = self::laps($walk->length() / $speed + $rules->wait, $signals, $rules);
            if ($laps < 1) {
                continue;
            }
            $lap = $rules->repeat / $laps;
            $times = self::times(self::windows($crossings, $meetings, $speed, $laps, $lap, $signals, $rules), count($ids), $lap, $rules->spacing);
            if ($times === null) {
                continue;
            }
            $timelines = [];
            foreach ($ids as $index => $id) {
                $timelines[$id] = self::walk($walk, $id, $speed, $times[$index], $laps, $lap, $rules);
            }

            return [$timelines, ['route' => $walk, 'speed' => $speed, 'lap' => $lap, 'laps' => $laps, 'times' => $times]];
        }

        throw new InvalidArgumentException("Route {$walk->id}: its walkers can't reach every crossing while its lanes wait, miss the walkers they meet and spread out; change its speed, its crossings or their offsets.");
    }

    /**
     * How many times a mover taking `$seconds` a time through can go through
     * in the repeat: as many as fit, fewer if that keeps each time through a
     * whole number of signal cycles, so every one meets the same signals.
     */
    private static function laps(float $seconds, Signals $signals, TrafficRules $rules): int
    {
        $laps = (int) floor($rules->repeat / $seconds);
        while ($laps > 1 && fmod($rules->repeat / $laps, $signals->cycle) > 1e-6) {
            $laps--;
        }

        return $laps;
    }

    /**
     * The times in, in [0, lap), from which a walker at `$speed` reaches
     * every crossing in its window and every meeting place while none of
     * the other way's walkers is there, on each of its laps.
     *
     * @param  list<array{0: float, 1: float, 2: int, 3: float}>  $crossings
     * @param  list<array{0: float, 1: float, 2: list<array{0: float, 1: float}>}>  $meetings
     * @return list<float>
     */
    private static function windows(array $crossings, array $meetings, float $speed, int $laps, float $lap, Signals $signals, TrafficRules $rules): array
    {
        $fits = [];
        $pad = $rules->margin / $speed;
        for ($time = 0.0; $time < $lap - 1e-9; $time += self::Grain) {
            for ($each = 0; $each < $laps; $each++) {
                $start = $time + $each * $lap;
                foreach ($crossings as [$from, $to, $phase, $offset]) {
                    if (! $signals->allows($phase, $offset, $start + $from / $speed, ($to - $from) / $speed)) {
                        continue 3;
                    }
                }
                foreach ($meetings as [$from, $to, $busy]) {
                    foreach ($busy as [$busyFrom, $busyTo]) {
                        if (self::overlap($start + $from / $speed - $pad, $start + $to / $speed + $pad, $busyFrom, $busyTo, $rules->repeat)) {
                            continue 4;
                        }
                    }
                }
            }
            $fits[] = round($time, 3);
        }

        return $fits;
    }

    /** Whether two time spans overlap, the repeat wrapping round. */
    private static function overlap(float $from, float $to, float $otherFrom, float $otherTo, float $repeat): bool
    {
        $shift = floor(($from - $otherFrom) / $repeat) * $repeat;

        return array_any([$shift - $repeat, $shift, $shift + $repeat], fn (float $by): bool => $from < $otherTo + $by && $otherFrom + $by < $to);
    }

    /**
     * `$count` times in from those that fit, spread as evenly round the lap
     * as they allow and at least `$spacing` seconds apart; null when they
     * can't be.
     *
     * @param  list<float>  $fits
     * @return list<float>|null
     */
    private static function times(array $fits, int $count, float $lap, float $spacing): ?array
    {
        if ($fits === []) {
            return null;
        }
        $chosen = [];
        for ($index = 0; $index < $count; $index++) {
            $target = fmod($fits[0] + $index * $lap / $count, $lap);
            $best = null;
            $bestDistance = INF;
            foreach ($fits as $time) {
                foreach ($chosen as $taken) {
                    $apart = abs($time - $taken);
                    if (min($apart, $lap - $apart) < $spacing - 1e-9) {
                        continue 2;
                    }
                }
                $distance = fmod($time - $target + $lap, $lap);
                if ($distance < $bestDistance) {
                    $bestDistance = $distance;
                    $best = $time;
                }
            }
            if ($best === null) {
                return null;
            }
            $chosen[] = $best;
        }

        return $chosen;
    }

    /**
     * One walker's way through, lap after lap: in at each lap's start,
     * along every leg at `$speed`, turning at the corners, out at the end.
     */
    private static function walk(Route $walk, string $id, float $speed, float $in, int $laps, float $lap, TrafficRules $rules): Timeline
    {
        $motions = [];
        $turns = [];
        $entry = $walk->points[0];
        $exit = $walk->points[$walk->legs()];
        for ($each = 0; $each < $laps; $each++) {
            $time = $in + $each * $lap;
            $yaw = $walk->leg(0)['heading'];
            $motions[] = new Motion($time, 0.0, $entry, $entry);
            $turns[] = new Turn($time, 0.0, $yaw);
            $before = INF;
            for ($index = 0; $index < $walk->legs(); $index++) {
                $leg = $walk->leg($index);
                $seconds = $leg['length'] / $speed;
                if ($index > 0) {
                    $turn = min($rules->turn['walk'], $seconds * 0.8, $before * 0.8);
                    $yaw += Route::wrap($leg['heading'] - $yaw);
                    $turns[] = new Turn($time - $turn / 2, $turn, $yaw);
                }
                $motions[] = new Motion($time, $seconds, $leg['from'], $leg['to']);
                $time += $seconds;
                $before = $seconds;
            }
            $motions[] = new Motion($time, 0.0, $exit, $entry, hidden: true);
        }

        return self::ordered($id, $walk->id, $rules->repeat, $motions, $turns, $speed);
    }

    /**
     * A lane's vehicles: as many laps each as the repeat holds with their
     * stops, each vehicle coming in a share of a lap after the one before
     * (later still if it would close on another).
     *
     * @param  list<string>  $ids
     * @param  list<array{0: float, 1: float, 2: float}>  $conflicts
     * @return array<string, Timeline>
     */
    private static function vehicles(Route $lane, array $ids, array $conflicts, Signals $signals, TrafficRules $rules): array
    {
        $count = count($ids);
        $worst = $lane->length() / $lane->speed + count($conflicts) * ($signals->cycle / 2 + 6 * $rules->ease / $lane->speed) + $rules->wait;
        for ($laps = max(1, self::laps($worst, $signals, $rules)); $laps >= 1; $laps--) {
            $lap = $rules->repeat / $laps;
            $timelines = [];
            $timed = [];
            foreach ($ids as $index => $id) {
                $kind = $lane->movers[$index];
                for ($later = 0.0; $later < $lap / $count; $later += self::Later) {
                    $timeline = self::drive($lane, $id, $kind, $index * $lap / $count + $later, $laps, $lap, $conflicts, $signals, $rules);
                    if ($timeline instanceof Timeline && self::keepsDistance($timeline, $kind, $timed, $rules)) {
                        $timelines[$id] = $timeline;
                        $timed[] = [$timeline, $kind];

                        continue 2;
                    }
                }

                continue 2;
            }

            return $timelines;
        }

        throw new InvalidArgumentException("Route {$lane->id}: its {$count} vehicles can't all get through and keep their distance; give it fewer.");
    }

    /**
     * Whether a vehicle stays `gap` metres clear of each one already timed
     * in its lane, bumper to bumper, whenever both are in sight.
     *
     * @param  list<array{0: Timeline, 1: PropKind}>  $others
     */
    private static function keepsDistance(Timeline $timeline, PropKind $kind, array $others, TrafficRules $rules): bool
    {
        foreach ($others as [$other, $otherKind]) {
            $apart = ($rules->footprint($kind)[1] + $rules->footprint($otherKind)[1]) / 2 + $rules->gap;
            for ($time = 0.0; $time < $rules->repeat; $time += self::Sample) {
                $here = $timeline->at($time);
                $there = $other->at($time);
                if (! $here['hidden'] && ! $there['hidden'] && hypot($here['x'] - $there['x'], $here['z'] - $there['z']) < $apart) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * One vehicle's way through, lap after lap, or null when it can't get
     * through in a lap with time to wait out of sight.
     *
     * @param  list<array{0: float, 1: float, 2: float}>  $conflicts
     */
    private static function drive(Route $lane, string $id, PropKind $kind, float $in, int $laps, float $lap, array $conflicts, Signals $signals, TrafficRules $rules): ?Timeline
    {
        $length = $lane->length();
        $speed = $lane->speed;
        $half = $rules->footprint($kind)[1] / 2 + $rules->margin;
        $places = Route::joined(array_map(fn (array $conflict): array => [max(0.0, $conflict[0] - $half), min($length, $conflict[1] + $half)], $conflicts), 2 * $rules->ease + 1.0);
        $offsets = array_map(function (array $place) use ($conflicts, $lane): float {
            $offsets = [];
            foreach ($conflicts as [$from, $to, $offset]) {
                if ($to >= $place[0] && $from <= $place[1]) {
                    $offsets[(string) $offset] = $offset;
                }
            }
            if (count($offsets) > 1) {
                throw new InvalidArgumentException("Route {$lane->id} meets ways of two waves at one stop: move them apart or give them one wave.");
            }

            return $offsets === [] ? 0.0 : array_first($offsets);
        }, $places);
        $point = function (float $distance) use ($lane): array {
            $at = $lane->at($distance);

            return [$at['x'], $at['z']];
        };
        $phase = $lane->phase();
        $entry = $lane->points[0];
        $motions = [];
        $turns = [];
        for ($each = 0; $each < $laps; $each++) {
            $start = $in + $each * $lap;
            $time = $start;
            $at = 0.0;
            $motions[] = new Motion($time, 0.0, $entry, $entry);
            $turns[] = new Turn($time, 0.0, $lane->leg(0)['heading']);
            foreach ($places as $index => [$stop, $clear]) {
                $arrive = $time + ($stop - $at) / $speed;
                if ($signals->allows($phase, $offsets[$index], $arrive, ($clear - $stop) / $speed)) {
                    continue;
                }
                $slow = min($rules->ease, $stop - $at);
                if ($stop - $slow > $at + 1e-6) {
                    $motions[] = new Motion($time, ($stop - $slow - $at) / $speed, $point($at), $point($stop - $slow));
                    $time += ($stop - $slow - $at) / $speed;
                }
                if ($slow > 1e-6) {
                    $motions[] = new Motion($time, 3 * $slow / $speed, $point($stop - $slow), $point($stop), Motion::Slow);
                    $time += 3 * $slow / $speed;
                }
                $at = $stop;
                $go = $signals->nextGo($phase, $offsets[$index], $time, self::fromRest($clear - $stop, $rules->ease, $speed));
                if ($go === null) {
                    return null;
                }
                $pull = min($rules->ease, $length - $at);
                $motions[] = new Motion($go, 3 * $pull / $speed, $point($at), $point($at + $pull), Motion::PullAway);
                $time = $go + 3 * $pull / $speed;
                $at += $pull;
            }
            if ($at < $length - 1e-6) {
                $motions[] = new Motion($time, ($length - $at) / $speed, $point($at), $point($length));
                $time += ($length - $at) / $speed;
            }
            $motions[] = new Motion($time, 0.0, $point($length), $entry, hidden: true);
            if ($time + $rules->wait > $start + $lap + 1e-9) {
                return null;
            }
        }

        return self::ordered($id, $lane->id, $rules->repeat, $motions, $turns, $speed);
    }

    /** Seconds to go `$distance` metres from a stop, pulling away over `$ease` metres to `$speed`. */
    public static function fromRest(float $distance, float $ease, float $speed): float
    {
        $pulling = 3 * $ease / $speed;

        return $distance <= $ease ? $pulling * ($distance / $ease) ** (1 / 3) : $pulling + ($distance - $ease) / $speed;
    }

    /**
     * A time put inside the repeat, [0, repeat), rounded to a tenth of a
     * millisecond: rounded first, so a time a hair under the repeat's end
     * starts the next one rather than falling between two ticks.
     */
    private static function within(float $time, float $repeat): float
    {
        $time = round(fmod(fmod($time, $repeat) + $repeat, $repeat), 4);

        return $time >= $repeat ? 0.0 : $time;
    }

    /**
     * A timeline with every move and turn put inside the repeat, in order.
     *
     * @param  list<Motion>  $motions
     * @param  list<Turn>  $turns
     */
    private static function ordered(string $id, string $route, float $repeat, array $motions, array $turns, float $speed): Timeline
    {
        $motions = array_map(fn (Motion $motion): Motion => new Motion(self::within($motion->start, $repeat), round($motion->duration, 4), $motion->from, $motion->to, $motion->ease, $motion->hidden), $motions);
        $turns = array_map(fn (Turn $turn): Turn => new Turn(self::within($turn->start, $repeat), round($turn->duration, 4), round($turn->yaw, 2)), $turns);
        usort($motions, fn (Motion $a, Motion $b): int => $a->start <=> $b->start);
        usort($turns, fn (Turn $a, Turn $b): int => $a->start <=> $b->start);

        return new Timeline($id, $route, $repeat, $motions, $turns, round($speed, 4));
    }
}
