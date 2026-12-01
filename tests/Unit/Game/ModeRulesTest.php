<?php

declare(strict_types=1);

use App\Game\Mode;
use App\Game\ModeRules;

function timed(): ModeRules
{
    return new ModeRules(Mode::Timed, 90);
}

function solo(): ModeRules
{
    return new ModeRules(Mode::Solo, 180, countsUp: true, endsWhenCleared: true, clearBonus: 100);
}

it('counts a Timed round down from its seconds and ends it at zero, whatever is left', function (): void {
    expect(timed()->shown(0))->toBe(90)
        ->and(timed()->shown(30))->toBe(60)
        ->and(timed()->shown(200))->toBe(0)
        ->and(timed()->over(89, 10))->toBeFalse()
        ->and(timed()->over(90, 10))->toBeTrue()
        ->and(timed()->over(10, 0))->toBeFalse()
        ->and(timed()->cleared(0))->toBeFalse()
        ->and(timed()->bonus(10, 0))->toBe(0);
});

it('counts a Solo round up to its limit, and ends it there or as soon as the city is clear', function (): void {
    expect(solo()->shown(0))->toBe(0)
        ->and(solo()->shown(42))->toBe(42)
        ->and(solo()->shown(500))->toBe(180)
        ->and(solo()->over(179, 3))->toBeFalse()
        ->and(solo()->over(180, 3))->toBeTrue()
        ->and(solo()->over(64, 0))->toBeTrue()
        ->and(solo()->cleared(0))->toBeTrue()
        ->and(solo()->cleared(1))->toBeFalse();
});

it('pays a Solo clear for every second left, and nothing for a round that ran out', function (): void {
    expect(solo()->bonus(100, 0))->toBe(8000)
        ->and(solo()->bonus(180, 0))->toBe(0)
        ->and(solo()->bonus(100, 2))->toBe(0);
});

it('hurries only a countdown, in its last seconds', function (): void {
    expect(timed()->hurrying(79, 10))->toBeFalse()
        ->and(timed()->hurrying(80, 10))->toBeTrue()
        ->and(solo()->hurrying(175, 10))->toBeFalse();
});

it('writes a clock as minutes and two-digit seconds', function (): void {
    expect(ModeRules::clock(90))->toBe('1:30')
        ->and(ModeRules::clock(7))->toBe('0:07')
        ->and(ModeRules::clock(180))->toBe('3:00')
        ->and(ModeRules::clock(-4))->toBe('0:00');
});
