<?php

declare(strict_types=1);

use App\Game\Tier;
use App\Game\TierLadder;

function ladder(): TierLadder
{
    return new TierLadder([
        new Tier(1, 0.4, 0, 10, 4.0),
        new Tier(2, 0.9, 3000, 14, 5.0),
        new Tier(3, 1.6, 12000, 20, 6.0),
    ], 0.9);
}

it('fits a thing whose footprint is at most 0.9 of the radius, and nothing bigger', function (): void {
    expect(ladder()->fits(0.36, ladder()->first()))->toBeTrue()
        ->and(ladder()->fits(0.37, ladder()->first()))->toBeFalse();
});

it('finds the smallest tier that swallows a size, or none', function (): void {
    expect(ladder()->smallestFitting(0.2)?->number)->toBe(1)
        ->and(ladder()->smallestFitting(0.8)?->number)->toBe(2)
        ->and(ladder()->smallestFitting(1.44)?->number)->toBe(3)
        ->and(ladder()->smallestFitting(1.45))->toBeNull();
});

it('reaches a tier at its points and reports progress toward the next', function (): void {
    expect(ladder()->at(2999)->number)->toBe(1)
        ->and(ladder()->at(3000)->number)->toBe(2)
        ->and(ladder()->progress(1500))->toBe(0.5)
        ->and(ladder()->progress(7500))->toBe(0.5)
        ->and(ladder()->progress(50000))->toBe(1.0)
        ->and(ladder()->next(ladder()->last()))->toBeNull();
});

it('refuses a ladder that does not start at 0 points or does not grow', function (): void {
    expect(fn (): TierLadder => new TierLadder([new Tier(1, 0.4, 10, 10, 4.0)], 0.9))->toThrow(InvalidArgumentException::class)
        ->and(fn (): TierLadder => new TierLadder([new Tier(1, 0.4, 0, 10, 4.0), new Tier(2, 0.3, 100, 10, 4.0)], 0.9))->toThrow(InvalidArgumentException::class)
        ->and(fn (): TierLadder => new TierLadder([new Tier(1, 0.4, 0, 10, 4.0)], 1.5))->toThrow(InvalidArgumentException::class);
});
