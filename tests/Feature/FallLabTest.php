<?php

declare(strict_types=1);

use App\Game\Level;
use App\Game\LevelLoader;
use App\Game\PropKind;
use App\Game\TrafficRules;
use App\Scenes\HoleRig;
use App\Scenes\PropModels;
use App\Scenes\Worlds;

/*
 * The fall lab (resources/levels/lab-falls.json): a test block, not a level
 * of the game, for seeing long things go in end first on a phone
 * (GULP_LEVEL=lab-falls, then Timed).
 */

it('builds the fall lab whole: no command set aside', function (): void {
    expect(resolve(Worlds::class)->city('lab-falls')->city()->validate())->toBe([]);
});

it('lays one lamp flat across the hole and one beside it, out of the mouth\'s reach', function (): void {
    $worlds = resolve(Worlds::class);
    $level = $worlds->level('lab-falls');
    $tier = $level->ladder->first();
    $mouth = $tier->radius * $worlds->rig('lab-falls')->lip();
    $commands = collect($worlds->city('lab-falls')->city()->toArray())->where('cmd', 'entity')->keyBy('id');
    $lamp = PropModels::of(PropKind::Lamp);
    $length = $lamp->height(0);
    [$holeX, $holeZ] = $level->holeStart;

    $across = $level->placement('lamp-0');
    $beside = $level->placement('lamp-1');

    expect($across?->tilt)->toBe(90.0)
        ->and(data_get($commands['lamp-0'] ?? null, 'rotation'))->toBe([90.0, 90.0, 0.0])
        ->and(data_get($commands['lamp-0'] ?? null, 'position.1'))->toBe($lamp->back(0))
        ->and(abs(($across->x ?? 0.0) + $length / 2 - $holeX))->toBeLessThan(0.1)
        ->and($across?->z)->toBe($holeZ)
        ->and(abs(($beside->z ?? 0.0) - $holeZ))->toBeGreaterThan($mouth + 0.5)
        ->and(data_get($commands[HoleRig::Funnel] ?? null, 'scale.1'))->toBe($worlds->rig('lab-falls')->drop($tier));
});

it('reads a thing tipped over from an `at` point\'s fourth number, and refuses one that is not a number', function (): void {
    $base = json_decode((string) file_get_contents(resource_path('levels/sunset-square.json')), true, flags: JSON_THROW_ON_ERROR);
    if (! is_array($base) || ! is_array($base['props'] ?? null) || ! is_array($base['props']['lamp'] ?? null)) {
        throw new RuntimeException('Sunset Square has no lamps.');
    }
    $loader = new LevelLoader(resource_path('levels'), 0.9, resolve(TrafficRules::class));
    $base['props']['lamp']['at'] = [[1.0, 2.0, 30.0, 90.0], [3.0, 4.0]];

    expect($loader->fromArray($base)->placement('lamp-0')?->tilt)->toBe(90.0)
        ->and($loader->fromArray($base)->placement('lamp-1')?->tilt)->toBe(0.0);

    $base['props']['lamp']['at'] = [[1.0, 2.0, 30.0, 'flat']];
    expect(fn (): Level => $loader->fromArray($base))->toThrow(InvalidArgumentException::class, 'tilt must be a number');
});
