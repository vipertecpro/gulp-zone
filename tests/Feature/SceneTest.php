<?php

declare(strict_types=1);

use App\Game\Level;
use App\Game\PropKind;
use App\Scenes\CityScene;
use App\Scenes\HoleRig;
use App\Scenes\HomeScene;
use App\Scenes\Layers;
use App\Scenes\PropModels;
use Illuminate\Support\Facades\Artisan;
use Vipertecpro\Game3d\Facades\Game3d;

it('builds the one world the engine takes whole: no command set aside', function (): void {
    expect(resolve(HomeScene::class)->build()->validate())->toBe([]);
});

it('circles the plaza behind the menu, edges dimmed, and starts at the automatic quality', function (): void {
    $commands = collect(resolve(HomeScene::class)->build()->toArray());

    expect($commands->firstWhere('cmd', 'camera.orbit'))->toMatchArray(['point' => [0.0, 0.0, 0.0], 'spin' => 4.0])
        ->and($commands->where('cmd', 'camera.orbit'))->toHaveCount(1)
        ->and(data_get($commands->firstWhere('cmd', 'look'), 'vignette.color'))->toBe('#0b0e26')
        ->and($commands->firstWhere('cmd', 'quality'))->toMatchArray(['preset' => 'auto']);
});

it('stands every thing in the city with a body on the layer of the tier that fits it', function (): void {
    $commands = resolve(HomeScene::class)->build()->toArray();
    $bodies = collect($commands)->where('cmd', 'body')->keyBy('entity');
    $level = resolve(Level::class);

    foreach ($level->placements as $placement) {
        expect($bodies[$placement->id]['layer'] ?? null)->toBe(Layers::fits($level->type($placement->kind)->tier));
    }
    expect($bodies['ground']['layer'] ?? null)->toBe(Layers::Ground)
        ->and($bodies[HoleRig::Hole]['follow'] ?? null)->toBeTrue()
        ->and($bodies[HoleRig::Bottom]['report'] ?? null)->toBeTrue();
});

it('lets only what fits fall, and wobbles what does not', function (): void {
    $commands = resolve(HomeScene::class)->build()->toArray();
    $mouth = collect($commands)->where('cmd', 'body')->firstWhere('entity', HoleRig::Mouth);

    expect(data_get($mouth, 'onContact.'.Layers::fits(1).'.0'))->toMatchArray(['cmd' => 'body.set', 'layer' => Layers::falling(1)])
        ->and(data_get($mouth, 'onContact.'.Layers::fits(2).'.0.cmd'))->toBe('punch')
        ->and(data_get($mouth, 'onContactEnd.'.Layers::falling(1).'.0'))->toMatchArray(['cmd' => 'body.set', 'layer' => Layers::fits(1)]);
});

it('grows in place: re-shapes the hole and widens the mouth to the new tier', function (): void {
    $level = resolve(Level::class);
    $batch = resolve(HoleRig::class)->grow(Game3d::scene('gulp'), $level->ladder->tiers[1], 0.6);
    $sets = collect($batch->toArray())->where('cmd', 'body.set')->keyBy('entity');

    expect($batch->validate())->toBe([])
        ->and(data_get($sets[HoleRig::Hole] ?? null, 'parts.0.inner'))->toBe(1.1)
        ->and(data_get($sets[HoleRig::Mouth] ?? null, 'onContact.'.Layers::fits(2).'.0.layer'))->toBe(Layers::falling(2))
        ->and(collect($batch->toArray())->where('cmd', 'body')->all())->toBe([]);
});

it('makes the shaft deep enough for the tallest thing that fits at each tier', function (): void {
    $rig = resolve(HoleRig::class);
    $level = resolve(Level::class);

    expect($rig->shaftDepth($level->ladder->last()))->toBeGreaterThan(18.0)
        ->and($rig->shaftDepth($level->ladder->first()))->toBeGreaterThan(4.0);
});

it('gives every kind a model file that exists, and lists its facts for the phone', function (): void {
    foreach (PropKind::cases() as $kind) {
        $model = PropModels::of($kind);
        foreach (array_keys($model->files) as $variant) {
            expect(resource_path('game3d/'.$model->file($variant)))->toBeFile($kind->value);
            if ($model->lighterFile($variant) !== null) {
                expect(resource_path('game3d/'.$model->lighterFile($variant)))->toBeFile($kind->value);
            }
        }
    }

    expect(Artisan::call('game3d:facts', ['--check' => true]))->toBe(0);
});

it('ships people with idle and walk clips, and cars, vans and the bus with four wheel nodes, for a city that moves later', function (): void {
    foreach (PropModels::of(PropKind::Person)->files as $file) {
        expect(Game3d::facts($file)->animations)->toContain('idle', 'walk');
    }
    foreach ([PropKind::Car, PropKind::Van, PropKind::Bus] as $kind) {
        $model = PropModels::of($kind);
        foreach (array_keys($model->files) as $variant) {
            foreach (array_filter([$model->file($variant), $model->lighterFile($variant)], fn (?string $file): bool => $file !== null) as $file) {
                expect(array_keys(Game3d::facts($file)->nodesNamed('wheel')))
                    ->toEqualCanonicalizing(['wheel-front-left', 'wheel-front-right', 'wheel-back-left', 'wheel-back-right']);
            }
        }
    }
});

it('scales every model to its design size, keeping its shape', function (): void {
    foreach (PropKind::cases() as $kind) {
        $model = PropModels::of($kind);
        foreach (array_keys($model->files) as $variant) {
            $size = array_map(fn (float $side): float => $side * $model->scale($variant), $model->facts($variant)->size());
            $fill = max(array_map(fn (float $side, float $fit): float => $side / $fit, $size, $model->fit));

            expect($fill)->toBeLessThanOrEqual(1.001, $kind->value)->toBeGreaterThan(0.999, $kind->value)
                ->and($model->lift($variant))->toBeGreaterThanOrEqual(0.0);
        }
    }
});

it('makes every thing narrow enough to drop through the hole of the tier that fits it', function (): void {
    $level = resolve(Level::class);

    foreach (PropKind::cases() as $kind) {
        $tier = $level->ladder->tiers[$level->type($kind)->tier - 1];

        expect(PropModels::of($kind)->footprint())->toBeLessThanOrEqual($level->ladder->fitRatio * $tier->radius, $kind->value);
    }
});

it('stands each thing on the ground with a body of its model\'s measured shape, painted in turn where it can be', function (): void {
    $commands = collect(resolve(HomeScene::class)->build()->toArray());
    $entities = $commands->where('cmd', 'entity')->keyBy('id');
    $bodies = $commands->where('cmd', 'body')->keyBy('entity');
    $level = resolve(Level::class);
    $car = $level->placementsOf(PropKind::Car)[0];
    $tree = $level->placementsOf(PropKind::Tree)[0];

    expect($entities[$car->id] ?? null)->toMatchArray(['model' => 'car-sedan', 'paint' => '#d9734e'])
        ->and(data_get($bodies[$car->id] ?? null, 'parts.0.shape'))->toBe('box')
        ->and(data_get($bodies[$tree->id] ?? null, 'parts.*.shape'))->toBe(['cylinder', 'sphere'])
        ->and($commands->where('cmd', 'model')->firstWhere('id', 'cone'))->toMatchArray(['file' => 'city/cone.glb', 'shared' => true])
        ->and(data_get($commands->where('cmd', 'model')->firstWhere('id', 'car-sedan'), 'lods.0.file'))->toBe('city/car-sedan-lod.glb');
});

it('cuts the mouth out of every piece of ground, and nothing else', function (): void {
    $primitives = collect(resolve(HomeScene::class)->build()->toArray())->where('cmd', 'primitive')->keyBy('id');
    $masked = $primitives->filter(fn (array $primitive): bool => ($primitive['maskedBy'] ?? null) !== null)->keys()->sort()->values()->all();

    expect($primitives['hole-opening'] ?? null)->toMatchArray(['shape' => 'cylinder', 'mask' => HoleRig::Cut, 'height' => 0.01])
        ->and($masked)->toBe(['ground', 'hole-glow', 'lawn', 'line', 'plaza', 'road'])
        ->and($primitives->filter(fn (array $primitive): bool => isset($primitive['mask']))->keys()->all())->toBe(['hole-opening']);
});

it('hangs an inside-out shaft under the mouth, deep enough for the largest size, and a rim ring above it', function (): void {
    $commands = collect(resolve(HomeScene::class)->build()->toArray());
    $shaft = $commands->where('cmd', 'primitive')->firstWhere('id', 'hole-shaft');
    $held = $commands->where('cmd', 'attach')->keyBy('entity');
    $deepest = resolve(HoleRig::class)->shaftDepth(resolve(Level::class)->ladder->last());

    expect($shaft)->toMatchArray(['insideOut' => true, 'lit' => false, 'radius' => 1.05, 'color' => HoleRig::ShaftColor])
        ->and($shaft['height'] ?? 0)->toBeGreaterThan($deepest)
        ->and($held[HoleRig::Shaft] ?? null)->toMatchArray(['to' => HoleRig::Hole])
        ->and(data_get($held[HoleRig::Shaft] ?? null, 'offset.1'))->toBe(round(-($deepest + 1.0) / 2 - 0.01, 3))
        ->and($held[HoleRig::Rim] ?? null)->toMatchArray(['to' => HoleRig::Hole, 'offset' => [0.0, 0.035, 0.0]]);
});

it('grows the mouth with one scale tween, which the shaft and the rim it holds take on', function (): void {
    $level = resolve(Level::class);
    $batch = resolve(HoleRig::class)->grow(Game3d::scene('gulp'), $level->ladder->tiers[2], 0.6)->toArray();

    expect(collect($batch)->where('cmd', 'tween')->all())->toHaveCount(1)
        ->and(collect($batch)->firstWhere('cmd', 'tween'))->toMatchArray(['entity' => HoleRig::Hole, 'to' => ['scale' => [1.8, 1.0, 1.8]]]);
});

it('keeps the hole still in the menu: its control is set up but off', function (): void {
    $control = collect(resolve(HomeScene::class)->build()->toArray())->firstWhere('cmd', 'control');

    expect($control)->toMatchArray(['entity' => HoleRig::Hole, 'input' => CityScene::Stick, 'enabled' => false]);
});
