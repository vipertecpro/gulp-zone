<?php

declare(strict_types=1);

use App\Game\Autopilot;
use App\Game\Level;
use App\Game\Placement;
use App\Game\PropKind;
use App\Game\PropType;
use App\Game\Tier;
use App\Game\TierLadder;

function town(): Level
{
    return new Level('town', 'Town', 60, 20, 20, [0.0, 0.0], new TierLadder([
        new Tier(1, 0.4, 0, 10, 4.0),
        new Tier(2, 0.9, 100, 14, 5.0),
    ], 0.9), 45, 45, 0.3, 0.6, PropKind::ClockTower, [
        'cone' => new PropType(PropKind::Cone, 0.2, 200, 1),
        'bench' => new PropType(PropKind::Bench, 0.75, 750, 2),
    ], [
        new Placement('cone-0', PropKind::Cone, 5.0, 0.0, 0),
        new Placement('cone-1', PropKind::Cone, 2.0, 0.0, 0),
        new Placement('bench-0', PropKind::Bench, 1.0, 0.0, 0),
    ]);
}

it('heads for the nearest thing that fits its size', function (): void {
    $pilot = new Autopilot(town());
    $small = town()->ladder->first();

    expect($pilot->next($small, 0, 0, [])?->id)->toBe('cone-1')
        ->and($pilot->next(town()->ladder->tiers[1], 0, 0, [])?->id)->toBe('bench-0');
});

it('leaves out what is gone, and stops when nothing that fits is left', function (): void {
    $pilot = new Autopilot(town());
    $small = town()->ladder->first();

    expect($pilot->next($small, 0, 0, ['cone-1' => true])?->id)->toBe('cone-0')
        ->and($pilot->next($small, 0, 0, ['cone-1' => true, 'cone-0' => true]))->toBeNull();
});
