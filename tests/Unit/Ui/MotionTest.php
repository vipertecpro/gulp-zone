<?php

declare(strict_types=1);

use App\Ui\Motion;
use Native\Mobile\Edge\SharedValue;

/**
 * The commas of a count-up to `$total`, read at `$progress` of its bar.
 *
 * @return array<int, float>
 */
function commas_at(float $progress, int $total): array
{
    return array_map(fn (SharedValue $comma): float => $comma->value(), Motion::thousands(SharedValue::make($progress), $total));
}

it('puts a thousands comma in a count-up only once the count reaches it, so 2000 reads 2,000', function (): void {
    expect(Motion::thousands(SharedValue::make(), 999))->toBe([])
        ->and(commas_at(0.0, 2000))->toBe([3 => 0.0])
        ->and(commas_at(0.4995, 2000))->toBe([3 => 0.0])
        ->and(commas_at(0.5, 2000))->toBe([3 => 1.0])
        ->and(commas_at(1.0, 2000))->toBe([3 => 1.0])
        ->and(array_keys(Motion::thousands(SharedValue::make(), 1_234_567)))->toBe([3, 6]);
});
