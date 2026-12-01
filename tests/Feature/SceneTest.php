<?php

declare(strict_types=1);

use App\Game\Level;
use App\Game\PropKind;
use App\Scenes\HoleRig;
use App\Scenes\HomeScene;
use App\Scenes\Layers;
use App\Scenes\Shape;
use App\Scenes\StandIns;
use App\Scenes\SunsetSquareScene;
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

it('makes every stand-in narrow enough to drop through the hole of the tier that fits it', function (): void {
    $level = resolve(Level::class);

    foreach (PropKind::cases() as $kind) {
        $look = StandIns::look($kind);
        $shapes = $look->body ?? [$look->main];
        $reach = max([0.0, ...array_map(fn (Shape $shape): float => $shape->footprint(), $shapes)]);
        $tier = $level->ladder->tiers[$level->type($kind)->tier - 1];

        expect($reach)->toBeLessThanOrEqual($level->ladder->fitRatio * $tier->radius, $kind->value);
    }
});

it('cuts the mouth out of every piece of ground, and nothing else', function (): void {
    $primitives = collect(resolve(HomeScene::class)->build()->toArray())->where('cmd', 'primitive')->keyBy('id');
    $masked = $primitives->filter(fn (array $primitive): bool => ($primitive['maskedBy'] ?? null) !== null)->keys()->sort()->values()->all();

    expect($primitives['hole-opening'] ?? null)->toMatchArray(['shape' => 'cylinder', 'mask' => HoleRig::Cut, 'height' => 0.01])
        ->and($masked)->toBe(['ground', 'hole-glow', 'lawn', 'line', 'plaza', 'road-ew', 'road-ns'])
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

    expect($control)->toMatchArray(['entity' => HoleRig::Hole, 'input' => SunsetSquareScene::Stick, 'enabled' => false]);
});
