<?php

declare(strict_types=1);

use App\Game\Combo;
use App\Game\Level;
use App\Game\LevelLoader;
use App\Game\PropKind;
use App\Game\Round;
use App\Game\Stars;

it('loads Sunset Square with the 160 things and 142,400 base points the design lists', function (): void {
    $level = resolve(Level::class);

    expect($level->id)->toBe('sunset-square')
        ->and($level->seconds)->toBe(90)
        ->and($level->placements)->toHaveCount(160)
        ->and($level->totalBasePoints())->toBe(142400)
        ->and($level->ladder->tiers)->toHaveCount(5)
        ->and($level->placementsOf(PropKind::Person))->toHaveCount(30)
        ->and($level->placementsOf(PropKind::ClockTower))->toHaveCount(1);
});

it('gives every kind the tier the fit rule says, so no level file can promise what the hole cannot swallow', function (): void {
    $level = resolve(Level::class);

    foreach ($level->types as $type) {
        expect($level->ladder->smallestFitting($type->size)?->number)->toBe($type->tier, $type->kind->value);
    }
});

it('keeps every thing inside the map', function (): void {
    $level = resolve(Level::class);

    foreach ($level->placements as $placement) {
        expect(abs($placement->x))->toBeLessThanOrEqual($level->width / 2)
            ->and(abs($placement->z))->toBeLessThanOrEqual($level->depth / 2);
    }
});

it('gives stars for shares of the city and the third for the clock tower', function (): void {
    $level = resolve(Level::class);
    $shop = $level->type(PropKind::Shop);
    $round = new Round(new Combo(1.2, 5));
    foreach (range(1, 10) as $_) {
        $round = $round->swallow($shop, 0)->round;
    }
    expect(Stars::earned($level, $round))->toBe(1);

    foreach (range(1, 10) as $_) {
        $round = $round->swallow($shop, 0)->round;
    }
    expect(Stars::earned($level, $round))->toBe(2)
        ->and(Stars::earned($level, $round->swallow($level->type(PropKind::ClockTower), 0)->round))->toBe(3)
        ->and(Stars::earned($level, new Round(new Combo(1.2, 5))))->toBe(0);
});

it('refuses a level file with an unknown kind or a bad position', function (): void {
    $loader = new LevelLoader(resource_path('levels'), 0.9);
    $base = json_decode((string) file_get_contents(resource_path('levels/sunset-square.json')), true, flags: JSON_THROW_ON_ERROR);
    if (! is_array($base) || ! is_array($base['props'] ?? null) || ! is_array($base['props']['cone'] ?? null)) {
        throw new RuntimeException('Sunset Square has no cones to break.');
    }

    $unknown = $base;
    $unknown['props']['rocket'] = ['size' => 1, 'points' => 1, 'tier' => 1, 'at' => [[0, 0]]];
    expect(fn (): Level => $loader->fromArray($unknown))->toThrow(InvalidArgumentException::class, "Unknown prop kind 'rocket'");

    $bad = $base;
    $bad['props'] = ['cone' => ['size' => 0.2, 'points' => 200, 'tier' => 1, 'at' => [['x']]]];
    expect(fn (): Level => $loader->fromArray($bad))->toThrow(InvalidArgumentException::class, 'props.cone.at[0]');

    expect(fn (): Level => $loader->load('nowhere'))->toThrow(InvalidArgumentException::class, 'No level file');
});
