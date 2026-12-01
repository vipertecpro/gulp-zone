<?php

declare(strict_types=1);

use App\Game\Level;
use App\Game\Placement;
use App\Game\PropKind;
use App\Game\Quality;
use App\Game\Settings;
use App\Scenes\CityLife;
use App\Scenes\HoleRig;
use App\Scenes\HomeScene;
use App\Scenes\Layers;
use App\Scenes\PropModels;
use App\Scenes\Worlds;
use App\Services\SettingsApplier;
use Illuminate\Support\Collection;
use Vipertecpro\Game3d\Facades\Game3d;

/*
| The living city (App\Scenes\CityLife): people walking and traffic driving
| each level's routes, carried round in the engine, and the fountain
| running. The routes' layouts are checked in LevelPathTest.
*/

/** @return Collection<int, array<string, mixed>> */
function home_commands(): Collection
{
    return collect(resolve(HomeScene::class)->build()->toArray());
}

/** The first mover of a kind in the menus' city. */
function first_mover(PropKind $kind): Placement
{
    $mover = collect(resolve(Level::class)->movers())->first(fn (Placement $placement): bool => $placement->kind === $kind);
    if (! $mover instanceof Placement) {
        throw new RuntimeException("No {$kind->value} goes round a route in the menus' city.");
    }

    return $mover;
}

it('sets every mover off round its route: a person tweened itself, a vehicle held by a carrier under the ground', function (): void {
    $commands = home_commands();
    $level = resolve(Level::class);
    $walker = first_mover(PropKind::Person);
    $car = first_mover(PropKind::Car);
    $carrier = CityLife::carrier($car->id);
    $walk = $level->route($walker->route ?? '');
    $depth = config()->float('gulp.life.carrier_depth');

    expect($commands->where('cmd', 'body')->firstWhere('entity', $walker->id))->toMatchArray(['motion' => 'kinematic', 'follow' => true, 'layer' => Layers::walking(1)])
        ->and($commands->where('cmd', 'tween')->firstWhere('entity', $walker->id))->toMatchArray([
            'id' => $walker->id, 'to' => ['position' => [$walk->points[1][0], 0.0, $walk->points[1][1]]], 'ease' => 'linear', 'report' => false,
        ])
        ->and($commands->where('cmd', 'attach')->firstWhere('entity', $walker->id))->toBeNull()
        ->and($commands->where('cmd', 'body')->firstWhere('entity', $car->id))->toMatchArray(['motion' => 'kinematic', 'follow' => true, 'layer' => Layers::driving(4)])
        ->and($commands->where('cmd', 'entity')->firstWhere('id', $carrier))->toMatchArray(['model' => CityLife::Mark, 'position' => [$car->x, -$depth, $car->z]])
        ->and($commands->where('cmd', 'body')->firstWhere('entity', $carrier))->toMatchArray(['motion' => 'kinematic', 'follow' => true, 'layer' => Layers::Carrier])
        ->and($commands->where('cmd', 'attach')->firstWhere('entity', $car->id))->toMatchArray(['to' => $carrier])
        ->and($commands->where('cmd', 'tween')->firstWhere('entity', $carrier))->toMatchArray(['id' => $carrier, 'ease' => 'linear', 'report' => false])
        ->and($commands->where('cmd', 'primitive')->firstWhere('id', CityLife::Mark))->toMatchArray(['shared' => true]);
    foreach ($level->movers() as $mover) {
        expect($commands->where('cmd', 'tween')->firstWhere('entity', $mover->kind->walks() ? $mover->id : CityLife::carrier($mover->id)))->not->toBeNull();
    }
});

it('turns every mover at each corner of its route on to the next, at the route\'s speed', function (): void {
    $commands = home_commands();
    $level = resolve(Level::class);
    $life = resolve(Worlds::class)->life($level->id);
    foreach ($level->routes as $route) {
        $corners = $route->corners($life->reach($route), config()->float($route->walked() ? 'gulp.life.turn.walk' : 'gulp.life.turn.drive'));
        $turned = $route->walked() ? Layers::walking(1) : Layers::Carrier;
        foreach ($corners as $index => $corner) {
            $sensor = $commands->where('cmd', 'body')->firstWhere('entity', CityLife::corner($route->id, $index));

            expect($sensor)->toMatchArray(['motion' => 'kinematic', 'sensor' => true, 'layer' => Layers::Corner, 'radius' => config()->float('gulp.life.corner')])
                ->and(data_get($sensor, "onContact.{$turned}.0"))->toMatchArray(['cmd' => 'tween', 'id' => '@other', 'entity' => '@other', 'duration' => $corner['seconds'], 'ease' => 'linear', 'report' => false])
                ->and(data_get($sensor, "onContact.{$turned}.0.to.position"))->toBe([$corner['to'][0], $route->walked() ? 0.0 : -config()->float('gulp.life.carrier_depth'), $corner['to'][1]])
                ->and(data_get($sensor, "onContact.{$turned}.1"))->toMatchArray(['cmd' => 'tween', 'entity' => '@other', 'to' => ['yaw' => $corner['yaw']], 'duration' => $corner['turn']]);
        }
    }
});

it('walks the people with their clip at their pace, out of step, and rolls the vehicles\' wheels', function (): void {
    $commands = home_commands();
    $level = resolve(Level::class);
    $walks = $commands->where('cmd', 'animate')->where('clip', CityLife::Walk);
    $car = first_mover(PropKind::Car);
    $model = PropModels::of(PropKind::Car);
    $speed = $level->route($car->route ?? '')->speed;
    $index = array_search($car, $level->placementsOf(PropKind::Car), true);
    $variant = $model->variant(is_int($index) ? $index : 0);

    expect($walks)->toHaveCount(count($level->walkers()))
        ->and($walks->pluck('time')->unique()->count())->toBeGreaterThan(1)
        ->and($walks->first())->toMatchArray(['loop' => true, 'speed' => round($level->route(first_mover(PropKind::Person)->route ?? '')->speed / config()->float('gulp.life.walk_pace'), 3)])
        ->and($commands->where('cmd', 'model')->firstWhere('id', 'car-sedan'))->toMatchArray(['rig' => (object) ['wheels' => 'wheel']])
        ->and($commands->where('cmd', 'model')->firstWhere('id', 'bus'))->toMatchArray(['rig' => (object) ['wheels' => 'wheel']])
        ->and($commands->where('cmd', 'entity')->firstWhere('id', $car->id)['velocity'] ?? null)->toBe([0.0, 0.0, round($speed / $model->scale($variant), 3)]);
});

it('lets the mouth take a mover mid-move: dynamic, let go of its carrier, falling, a person in its fall and a vehicle\'s wheels stopped', function (): void {
    $level = resolve(Level::class);
    $batch = resolve(HoleRig::class)->grow(Game3d::scene('gulp'), $level->ladder->tiers[3], 0.6);
    $mouth = collect($batch->toArray())->where('cmd', 'body.set')->firstWhere('entity', HoleRig::Mouth);

    expect(data_get($mouth, 'onContact.'.Layers::walking(1)))->toBe([
        ['cmd' => 'body.set', 'entity' => '@other', 'layer' => Layers::falling(1), 'friction' => config()->float('gulp.hole.fall_friction'), 'motion' => 'dynamic'],
        ['cmd' => 'animate', 'entity' => '@other', 'clip' => CityLife::Fall, 'loop' => false],
    ])
        ->and(data_get($mouth, 'onContact.'.Layers::driving(4).'.0'))->toMatchArray(['cmd' => 'body.set', 'motion' => 'dynamic', 'layer' => Layers::falling(4)])
        ->and(data_get($mouth, 'onContact.'.Layers::driving(4).'.1'))->toBe(['cmd' => 'attach', 'entity' => '@other', 'enabled' => false])
        ->and(data_get($mouth, 'onContact.'.Layers::driving(4).'.2'))->toBe(['cmd' => 'entity', 'id' => '@other', 'velocity' => [0.0, 0.0, 0.0]])
        ->and(data_get($mouth, 'onContact.'.Layers::driving(5).'.0.cmd'))->toBe('punch');
});

it('keeps the corners to what they turn (people and carriers), and the carriers out of everything else', function (): void {
    $pairs = Layers::passThrough(5);

    expect($pairs)->toContain([Layers::Carrier, Layers::Ground], [Layers::Carrier, Layers::Mouth], [Layers::Carrier, Layers::falling(1)], [Layers::Corner, Layers::fits(1)], [Layers::Hole, Layers::driving(4)])
        ->and(in_array([Layers::Carrier, Layers::Corner], $pairs, true))->toBeFalse()
        ->and(in_array([Layers::Corner, Layers::walking(1)], $pairs, true))->toBeFalse();
});

it('runs the fountain: a spray riding the top of it, so it goes down the hole with it', function (): void {
    $spray = home_commands()->where('cmd', 'effect')->firstWhere('id', 'fountain-spray-0');

    expect($spray)->toMatchArray(['entity' => 'fountain-0', 'follow' => true, 'offset' => [0.0, PropModels::of(PropKind::Fountain)->height(0), 0.0], 'count' => config()->integer('gulp.life.fountain.count')]);
});

it('stops all but the low budget of walkers on low quality, and leaves the city walking on any other', function (): void {
    $life = resolve(Worlds::class)->life(config()->string('gulp.level'));
    $walkers = resolve(Level::class)->walkers();
    $low = config()->integer('gulp.life.walkers.low');
    $applier = resolve(SettingsApplier::class);
    $thinned = collect($applier->quality(new Settings(quality: Quality::Low), Game3d::scene('gulp'), $life)->toArray());
    $medium = collect($applier->quality(new Settings(quality: Quality::Medium), Game3d::scene('gulp'), $life)->toArray());

    expect($thinned->firstWhere('cmd', 'quality'))->toMatchArray(['preset' => 'low'])
        ->and($thinned->where('cmd', 'tween')->pluck('id')->all())->toBe(array_map(fn (Placement $walker): string => $walker->id, array_slice($walkers, $low)))
        ->and($thinned->where('cmd', 'tween')->pluck('to')->unique()->all())->toBe([[]])
        ->and($thinned->where('cmd', 'animate')->pluck('clip')->unique()->all())->toBe([CityLife::Idle])
        ->and($medium->where('cmd', 'tween'))->toBeEmpty()
        ->and(count($walkers))->toBeGreaterThan($low);
});
