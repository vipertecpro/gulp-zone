<?php

declare(strict_types=1);

use App\Game\Combo;
use App\Game\PropKind;
use App\Game\PropType;
use App\Game\Round;

it('adds base points for growth and base times the combo for the score', function (): void {
    $cone = new PropType(PropKind::Cone, 0.2, 200, 1);
    $round = new Round(new Combo(1.2, 5));

    $first = $round->swallow($cone, 1.0);
    $second = $first->round->swallow($cone, 1.5);

    expect($first->gained)->toBe(200)
        ->and($second->gained)->toBe(400)
        ->and($second->multiplier)->toBe(2)
        ->and($second->round->basePoints)->toBe(400)
        ->and($second->round->score)->toBe(600)
        ->and($second->round->eaten)->toBe(['cone' => 2])
        ->and($second->round->ate(PropKind::Cone))->toBeTrue()
        ->and($second->round->ate(PropKind::ClockTower))->toBeFalse();
});
