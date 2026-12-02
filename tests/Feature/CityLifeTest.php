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

it('puts every mover on a carrier with no body, under the ground where its timing starts it', function (): void {
    $commands = home_commands();
    $level = resolve(Level::class);
    $depth = config()->float('gulp.life.carrier_depth');
    $hidden = config()->float('gulp.life.hidden_depth');
    $walker = first_mover(PropKind::Person);
    $car = first_mover(PropKind::Car);

    expect($commands->where('cmd', 'body')->firstWhere('entity', $walker->id))->toMatchArray(['motion' => 'kinematic', 'follow' => true, 'layer' => Layers::walking(1)])
        ->and($commands->where('cmd', 'body')->firstWhere('entity', $car->id))->toMatchArray(['motion' => 'kinematic', 'follow' => true, 'layer' => Layers::driving(4)])
        ->and($commands->where('cmd', 'primitive')->firstWhere('id', CityLife::Mark))->toMatchArray(['shared' => true]);
    foreach ($level->movers() as $mover) {
        $start = $level->timeline($mover->id)->at(0.0);
        $carrier = CityLife::carrier($mover->id);

        expect($commands->where('cmd', 'entity')->firstWhere('id', $carrier))->toMatchArray([
            'model' => CityLife::Mark,
            'position' => [round($start['x'], 3), $start['hidden'] ? -$hidden : -$depth, round($start['z'], 3)],
        ])
            ->and($commands->where('cmd', 'attach')->firstWhere('entity', $mover->id))->toMatchArray(['to' => $carrier])
            ->and($commands->where('cmd', 'body')->firstWhere('entity', $carrier))->toBeNull();
    }
});

it('runs a clock far under the ground whose sensor at each track\'s end hands out the next tick and sets it off again', function (): void {
    $commands = home_commands();
    $level = resolve(Level::class);
    $life = resolve(Worlds::class)->life($level->id);
    $tick = config()->float('gulp.life.tick');
    $ticks = (int) round(config()->float('gulp.life.repeat') / $tick);

    expect($life->ticks())->toBe($ticks)
        ->and($commands->where('cmd', 'body')->firstWhere('entity', CityLife::Clock))->toMatchArray(['motion' => 'kinematic', 'follow' => true, 'layer' => Layers::Clock]);
    for ($index = 0; $index < $ticks; $index++) {
        $sensor = $commands->where('cmd', 'body')->firstWhere('entity', CityLife::tickSensor($index));
        $rule = data_get($sensor, 'onContact.'.Layers::Clock);
        expect($rule)->toBeArray();
        $rule = is_array($rule) ? array_values($rule) : [];

        expect($sensor)->toMatchArray(['motion' => 'kinematic', 'sensor' => true, 'layer' => Layers::Tick])
            // Back to the next track's start at once, then a tick less its run of six steps: a whole number of steps.
            ->and($rule[0])->toMatchArray(['cmd' => 'tween', 'entity' => CityLife::Clock, 'duration' => 0.0])
            ->and($rule[1])->toMatchArray(['cmd' => 'tween', 'id' => CityLife::Clock, 'entity' => CityLife::Clock, 'duration' => 0.1, 'delay' => round(($tick * 60 - 5.5) / 60, 6), 'ease' => 'linear'])
            ->and(array_slice($rule, 2))->toBe($life->tick(($index + 1) % $ticks));
    }
});

it('hands out every move and turn of every mover once a repeat, each waiting its time from its tick\'s start', function (string $id): void {
    $level = resolve(Worlds::class)->level($id);
    $life = resolve(Worlds::class)->life($id);
    $tick = config()->float('gulp.life.tick');
    $handed = collect(range(0, $life->ticks() - 1))->flatMap(fn (int $index): array => $life->tick($index));
    $moves = array_sum(array_map(fn (Placement $mover): int => count($level->timeline($mover->id)->motions) + count($level->timeline($mover->id)->turns), $level->movers()));

    expect($handed)->toHaveCount($moves)
        ->and($handed->pluck('id')->unique()->all())->toBe([''])
        ->and($handed->pluck('report')->unique()->all())->toBe([false])
        ->and($handed->min('delay'))->toBeGreaterThanOrEqual(0.0)
        ->and($handed->max('delay'))->toBeLessThan($tick)
        ->and($handed->pluck('entity')->every(fn (mixed $entity): bool => is_string($entity) && str_starts_with($entity, 'carrier-')))->toBeTrue();
})->with(['sunset-square', 'cone-corner', 'park-ring', 'hydrant-lanes', 'old-town-square', 'lab-life']);

it('starts the city as its timing has it: the first tick and whatever is under way go with the scene', function (): void {
    $commands = home_commands();
    $life = resolve(Worlds::class)->life(resolve(Level::class)->id);
    $tweens = $commands->where('cmd', 'tween')->values()->all();

    expect($life->tick(0))->not->toBeEmpty();
    foreach ([...$life->started(), ...$life->tick(0)] as $command) {
        expect($tweens)->toContain($command);
    }
});

it('walks the people with their clip at their timed pace, out of step, and rigs the vehicles\' wheels to roll as they are carried', function (): void {
    $commands = home_commands();
    $level = resolve(Level::class);
    $walks = $commands->where('cmd', 'animate')->where('clip', CityLife::Walk);
    $walker = first_mover(PropKind::Person);
    $car = first_mover(PropKind::Car);

    expect($walks)->toHaveCount(count($level->walkers()))
        ->and($walks->pluck('time')->unique()->count())->toBeGreaterThan(1)
        ->and($walks->firstWhere('entity', $walker->id))->toMatchArray(['loop' => true, 'speed' => round($level->timeline($walker->id)->speed / config()->float('gulp.life.walk_pace'), 3)])
        ->and($commands->where('cmd', 'model')->firstWhere('id', 'car-sedan'))->toMatchArray(['rig' => (object) ['wheels' => 'wheel']])
        ->and($commands->where('cmd', 'model')->firstWhere('id', 'bus'))->toMatchArray(['rig' => (object) ['wheels' => 'wheel']])
        ->and($commands->where('cmd', 'entity')->firstWhere('id', $car->id))->not->toHaveKey('velocity');
});

it('lets the mouth take a mover mid-move: dynamic, let go of its carrier, falling, a person in its fall', function (): void {
    $level = resolve(Level::class);
    $batch = resolve(HoleRig::class)->grow(Game3d::scene('gulp'), $level->ladder->tiers[3], 0.6);
    $mouth = collect($batch->toArray())->where('cmd', 'body.set')->firstWhere('entity', HoleRig::Mouth);
    $letGo = ['cmd' => 'attach', 'entity' => '@other', 'enabled' => false];

    expect(data_get($mouth, 'onContact.'.Layers::walking(1)))->toBe([
        ['cmd' => 'body.set', 'entity' => '@other', 'layer' => Layers::falling(1), 'friction' => config()->float('gulp.hole.fall_friction'), 'motion' => 'dynamic'],
        $letGo,
        ['cmd' => 'animate', 'entity' => '@other', 'clip' => CityLife::Fall, 'loop' => false],
    ])
        ->and(data_get($mouth, 'onContact.'.Layers::driving(4).'.0'))->toMatchArray(['cmd' => 'body.set', 'motion' => 'dynamic', 'layer' => Layers::falling(4)])
        ->and(data_get($mouth, 'onContact.'.Layers::driving(4).'.1'))->toBe($letGo)
        ->and(data_get($mouth, 'onContact.'.Layers::driving(4)))->toHaveCount(2)
        ->and(data_get($mouth, 'onContact.'.Layers::driving(5).'.0.cmd'))->toBe('punch');
});

it('keeps the clock and its sensors to each other, out of everything else', function (): void {
    $pairs = Layers::passThrough(5);

    expect($pairs)->toContain([Layers::Clock, Layers::Ground], [Layers::Clock, Layers::Mouth], [Layers::Clock, Layers::walking(1)], [Layers::Tick, Layers::driving(4)], [Layers::Tick, Layers::fits(1)], [Layers::Hole, Layers::driving(4)], [Layers::Rider, Layers::Mouth], [Layers::Rider, Layers::falling(2)])
        ->and(in_array([Layers::Clock, Layers::Tick], $pairs, true))->toBeFalse()
        ->and(in_array([Layers::Rider, Layers::Bottom], $pairs, true))->toBeFalse();
});

it('puts a rider on every scooter that drives: a person standing on its deck, held by it, whom the shaft\'s bottom takes away', function (): void {
    $commands = home_commands();
    $level = resolve(Level::class);
    $riding = PropModels::riding($level);
    $people = count($level->placementsOf(PropKind::Person));
    $bottom = collect(resolve(HoleRig::class)->build(Game3d::scene('gulp'), $level->ladder->first(), 0.0, 0.0)->toArray())->where('cmd', 'body')->firstWhere('entity', HoleRig::Bottom);
    $instances = $commands->where('cmd', 'model')->filter(fn (array $model): bool => is_string($model['id'] ?? null) && str_starts_with($model['id'], 'person'))->sum('instances');

    expect($riding)->toHaveCount(2)
        ->and($instances)->toBe($people + count($riding))
        ->and(data_get($bottom, 'onContact.'.Layers::Rider))->toBe([['cmd' => 'entity.remove', 'id' => '@other']]);
    foreach ($riding as $scooter) {
        $rider = CityLife::rider($scooter->id);

        expect($commands->where('cmd', 'attach')->firstWhere('entity', $rider))->toMatchArray(['to' => $scooter->id])
            ->and($commands->where('cmd', 'body')->firstWhere('entity', $rider))->toMatchArray(['motion' => 'kinematic', 'follow' => true, 'sensor' => true, 'layer' => Layers::Rider])
            ->and($commands->where('cmd', 'animate')->firstWhere('entity', $rider))->toMatchArray(['clip' => CityLife::Idle, 'loop' => true]);
    }
});

it('runs the fountain: a spray riding the top of it, so it goes down the hole with it', function (): void {
    $spray = home_commands()->where('cmd', 'effect')->firstWhere('id', 'fountain-spray-0');

    expect($spray)->toMatchArray(['entity' => 'fountain-0', 'follow' => true, 'offset' => [0.0, PropModels::of(PropKind::Fountain)->height(0), 0.0], 'count' => config()->integer('gulp.life.fountain.count')]);
});

it('stops whole walking ways on low quality until no more than its budget walk, their people standing along them off the roads', function (): void {
    $life = resolve(Worlds::class)->life(config()->string('gulp.level'));
    $level = resolve(Level::class);
    $low = config()->integer('gulp.life.walkers.low');
    $applier = resolve(SettingsApplier::class);
    $thinned = collect($applier->quality(new Settings(quality: Quality::Low), Game3d::scene('gulp'), $life)->toArray());
    $medium = collect($applier->quality(new Settings(quality: Quality::Medium), Game3d::scene('gulp'), $life)->toArray());
    $stands = $life->stands();
    $stopped = array_keys($stands);
    $routes = array_unique(array_map(fn (string $id): ?string => $level->placement($id)?->route, $stopped));

    expect($thinned->firstWhere('cmd', 'quality'))->toMatchArray(['preset' => 'low', 'contactShadows' => false])
        ->and(count($level->walkers()) - count($stopped))->toBeLessThanOrEqual($low)
        ->and($thinned->where('cmd', 'attach')->pluck('entity')->all())->toBe($stopped)
        ->and($thinned->where('cmd', 'attach')->pluck('enabled')->unique()->all())->toBe([false])
        ->and($thinned->where('cmd', 'tween')->pluck('entity')->all())->toBe($stopped)
        ->and($thinned->where('cmd', 'animate')->pluck('clip')->unique()->all())->toBe([CityLife::Idle])
        ->and($medium->where('cmd', 'attach'))->toBeEmpty();
    // Whole ways stop: no one still walks a way whose people stand along it.
    foreach ($level->walkers() as $walker) {
        expect(in_array($walker->route, $routes, true))->toBe(isset($stands[$walker->id]), $walker->id);
    }
    foreach ($stands as $id => [$x, $z]) {
        expect(abs($x))->toBeLessThan($level->width / 2)
            ->and(abs($z))->toBeLessThan($level->depth / 2);
        foreach ($level->ground->roads as [$roadX, $roadZ, $width, $depth]) {
            expect(abs($x - $roadX) >= $width / 2 || abs($z - $roadZ) >= $depth / 2)->toBeTrue($id);
        }
    }
});
