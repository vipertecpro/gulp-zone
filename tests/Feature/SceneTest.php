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

it('builds scenes the engine takes whole: no command set aside', function (): void {
    expect(resolve(SunsetSquareScene::class)->build()->validate())->toBe([])
        ->and(resolve(HomeScene::class)->build()->validate())->toBe([]);
});

it('circles the plaza behind the menu, edges dimmed, and starts at the automatic quality', function (): void {
    $commands = collect(resolve(HomeScene::class)->build()->toArray());

    expect($commands->firstWhere('cmd', 'camera.orbit'))->toMatchArray(['point' => [0.0, 0.0, 0.0], 'spin' => 4.0])
        ->and($commands->where('cmd', 'camera.orbit'))->toHaveCount(1)
        ->and(data_get($commands->firstWhere('cmd', 'look'), 'vignette.color'))->toBe('#0b0e26')
        ->and($commands->firstWhere('cmd', 'quality'))->toMatchArray(['preset' => 'auto']);
});

it('stands every thing in the city with a body on the layer of the tier that fits it', function (): void {
    $commands = resolve(SunsetSquareScene::class)->build()->toArray();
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
    $commands = resolve(SunsetSquareScene::class)->build()->toArray();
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

it('turns the menu vignette off for the round, as the look outlasts a scene', function (): void {
    $look = collect(resolve(SunsetSquareScene::class)->build()->toArray())->firstWhere('cmd', 'look');

    expect(data_get($look, 'vignette'))->toBeFalse();
});
