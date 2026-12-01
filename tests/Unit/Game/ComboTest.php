<?php

declare(strict_types=1);

use App\Game\Combo;

it('starts each run of swallows at x1 and adds one per swallow inside the window', function (): void {
    $combo = new Combo(1.2, 5)->swallowAt(1.0);
    expect($combo->multiplier)->toBe(1);

    $combo = $combo->swallowAt(2.1)->swallowAt(3.2);
    expect($combo->multiplier)->toBe(3);
});

it('stops rising at the cap', function (): void {
    $combo = new Combo(1.2, 5);
    foreach (range(1, 8) as $swallow) {
        $combo = $combo->swallowAt($swallow * 0.5);
    }
    expect($combo->multiplier)->toBe(5);
});

it('drops back to x1 once the window passes without a swallow', function (): void {
    $combo = new Combo(1.2, 5)->swallowAt(1.0)->swallowAt(1.5);
    expect($combo->at(2.6))->toBe(2)
        ->and($combo->at(2.8))->toBe(1)
        ->and($combo->swallowAt(3.0)->multiplier)->toBe(1);
});
