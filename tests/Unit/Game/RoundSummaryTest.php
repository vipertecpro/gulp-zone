<?php

declare(strict_types=1);

use App\Game\Award;
use App\Game\Mode;
use App\Game\ModeRules;
use App\Game\RoundSummary;

it('sums up a round from its rules and award, and survives the trip through navigation data', function (): void {
    $summary = RoundSummary::of(new ModeRules(Mode::Solo, 180, true, true, 100), 'sunset-square', new Award(512, 4800, 2, 4, ['monster-mouth']), [
        'score' => 4800, 'bonus' => 1200, 'stars' => 3, 'percent' => 71, 'seconds' => 168, 'cleared' => true,
    ], 3000, 150);
    $back = RoundSummary::fromArray($summary->toArray());

    expect($back)->toEqual($summary)
        ->and($back->mode)->toBe(Mode::Solo)
        ->and($back->level)->toBe('sunset-square')
        ->and($back->percent)->toBe(71)
        ->and($back->opened)->toBeFalse()
        ->and($back->coins)->toBe(512)
        ->and($back->newBest())->toBeTrue()
        ->and($back->leveledUp())->toBeTrue()
        ->and($back->unlocks)->toBe(['monster-mouth']);
});

it('reads missing or broken data as a round that earned nothing', function (): void {
    $summary = RoundSummary::fromArray(['mode' => 'chess', 'score' => '12', 'stars' => 9, 'unlocks' => ['alien-maw', 4], 'cleared' => 'yes']);

    expect($summary->mode)->toBe(Mode::Timed)
        ->and($summary->score)->toBe(0)
        ->and($summary->stars)->toBe(3)
        ->and($summary->cleared)->toBeFalse()
        ->and($summary->levelBefore)->toBe(1)
        ->and($summary->unlocks)->toBe(['alien-maw'])
        ->and($summary->newBest())->toBeFalse()
        ->and($summary->leveledUp())->toBeFalse()
        ->and($summary->level)->toBe('')
        ->and($summary->percent)->toBe(0);
});

it('passes a Levels round only with a star, and every other round', function (): void {
    expect(RoundSummary::fromArray(['mode' => 'levels', 'stars' => 0])->passed())->toBeFalse()
        ->and(RoundSummary::fromArray(['mode' => 'levels', 'stars' => 1])->passed())->toBeTrue()
        ->and(RoundSummary::fromArray(['mode' => 'timed', 'stars' => 0])->passed())->toBeTrue();
});

it('is a new best only above the best before it', function (): void {
    $tie = RoundSummary::fromArray(['score' => 3000, 'best' => 3000]);

    expect($tie->newBest())->toBeFalse()
        ->and(RoundSummary::fromArray(['score' => 3001, 'best' => 3000])->newBest())->toBeTrue();
});
