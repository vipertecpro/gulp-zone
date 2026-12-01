<?php

declare(strict_types=1);

use App\Game\Campaign;
use App\Game\NodeState;
use App\Game\PathNode;

function path(): Campaign
{
    return new Campaign(['one', 'two', 'three', 'four']);
}

it('opens only the first level to a new player, and marks it as the one to play', function (): void {
    $nodes = path()->nodes([]);

    expect(array_map(fn (PathNode $node): NodeState => $node->state, $nodes))->toBe([NodeState::Open, NodeState::Locked, NodeState::Locked, NodeState::Locked])
        ->and(array_map(fn (PathNode $node): bool => $node->current, $nodes))->toBe([true, false, false, false])
        ->and($nodes[0]->number)->toBe(1)
        ->and($nodes[3]->level)->toBe('four');
});

it('opens each level once the one before has a star, and keeps its best stars', function (): void {
    $nodes = path()->nodes(['one' => 3, 'two' => 1]);

    expect(array_map(fn (PathNode $node): NodeState => $node->state, $nodes))->toBe([NodeState::Cleared, NodeState::Cleared, NodeState::Open, NodeState::Locked])
        ->and(array_map(fn (PathNode $node): int => $node->stars, $nodes))->toBe([3, 1, 0, 0])
        ->and($nodes[2]->current)->toBeTrue()
        ->and(path()->unlocked('three', ['one' => 3, 'two' => 1]))->toBeTrue()
        ->and(path()->unlocked('four', ['one' => 3, 'two' => 1]))->toBeFalse();
});

it('keeps a level locked behind one with no star, whatever stars come after it', function (): void {
    $nodes = path()->nodes(['one' => 2, 'three' => 3]);

    expect($nodes[2]->state)->toBe(NodeState::Locked)
        ->and($nodes[1]->current)->toBeTrue()
        ->and(path()->unlocked('three', ['one' => 2, 'three' => 3]))->toBeFalse()
        ->and(path()->unlocked('elsewhere', []))->toBeFalse();
});

it('numbers the levels and knows the next one', function (): void {
    expect(path()->number('three'))->toBe(3)
        ->and(path()->number('nowhere'))->toBeNull()
        ->and(path()->next('three'))->toBe('four')
        ->and(path()->next('four'))->toBeNull()
        ->and(path()->nodes(['one' => 1, 'two' => 1, 'three' => 1, 'four' => 2])[3]->current)->toBeFalse();
});

it('refuses a path that visits a level twice', function (): void {
    new Campaign(['one', 'two', 'one']);
})->throws(InvalidArgumentException::class);
