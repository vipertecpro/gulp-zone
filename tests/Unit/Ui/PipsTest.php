<?php

declare(strict_types=1);

use App\Ui\Pips;

it('keeps full pips lit and empty ones dark, and lights the rest in turn as the fill passes', function (): void {
    expect(Pips::fill(0.25, 0.75, 4))->toBe([1.0, [0.0, 0.5], [0.5, 1.0], 0.0]);
});

it('lights every pip in order on a fill from empty to full', function (): void {
    expect(Pips::fill(0.0, 1.0, 4))->toBe([[0.0, 0.25], [0.25, 0.5], [0.5, 0.75], [0.75, 1.0]]);
});

it('leaves the bar as it is when the fill does not move, and holds shares to 0 to 1', function (): void {
    expect(Pips::fill(0.5, 0.5, 4))->toBe([1.0, 1.0, 0.0, 0.0])
        ->and(Pips::fill(-1.0, 3.0, 2))->toBe([[0.0, 0.5], [0.5, 1.0]]);
});
