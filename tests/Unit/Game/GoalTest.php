<?php

declare(strict_types=1);

use App\Game\Combo;
use App\Game\Goal;
use App\Game\GoalKind;
use App\Game\Level;
use App\Game\Placement;
use App\Game\PropKind;
use App\Game\PropType;
use App\Game\Round;
use App\Game\Tier;
use App\Game\TierLadder;

/** A corner of 10 cones, 4 benches and a bus shelter: 6,400 base points, three sizes. */
function corner(?Goal $goal = null): Level
{
    $placements = [];
    foreach (range(0, 9) as $index) {
        $placements[] = new Placement('cone-'.$index, PropKind::Cone, $index, 0.0, 0.0);
    }
    foreach (range(0, 3) as $index) {
        $placements[] = new Placement('bench-'.$index, PropKind::Bench, $index * 2, 5.0, 0.0);
    }
    $placements[] = new Placement('bus_shelter-0', PropKind::BusShelter, 0.0, 9.0, 0.0);

    return new Level('corner', 'Corner', 60, 20, 20, [0.0, 0.0], new TierLadder([
        new Tier(1, 0.6, 0, 10, 4.0),
        new Tier(2, 1.1, 3000, 14, 5.0),
        new Tier(3, 1.8, 6000, 20, 6.0),
    ], 0.9), 45, 45, 0.3, 0.6, PropKind::ClockTower, [
        'cone' => new PropType(PropKind::Cone, 0.2, 200, 1),
        'bench' => new PropType(PropKind::Bench, 0.75, 750, 2),
        'bus_shelter' => new PropType(PropKind::BusShelter, 1.4, 1400, 3),
    ], $placements, goal: $goal);
}

/** A round that swallowed these, each once. */
function ate(Level $level, PropKind ...$kinds): Round
{
    $round = new Round(new Combo(1.2, 5));
    foreach ($kinds as $kind) {
        $round = $round->swallow($level->type($kind), 0.0)->round;
    }

    return $round;
}

it('meets an eat goal at its share, then stars a larger share by the end', function (): void {
    $goal = new Goal(GoalKind::Eat, 60, 0.65, 0.9, share: 0.4);
    $level = corner($goal);
    $short = ate($level, ...[...array_fill(0, 10, PropKind::Cone), PropKind::Bench]);

    expect($goal->met($level, ate($level, ...array_fill(0, 10, PropKind::Cone))))->toBeFalse()
        ->and($goal->stars($level, ate($level, ...array_fill(0, 10, PropKind::Cone)), 50))->toBe(0)
        ->and($goal->met($level, $short))->toBeTrue()
        ->and($goal->stars($level, $short, 0))->toBe(1)
        ->and($goal->stars($level, ate($level, ...array_fill(0, 10, PropKind::Cone), ...array_fill(0, 3, PropKind::Bench)), 0))->toBe(2)
        ->and($goal->stars($level, ate($level, ...array_fill(0, 10, PropKind::Cone), ...array_fill(0, 4, PropKind::Bench), ...[PropKind::BusShelter]), 0))->toBe(3)
        ->and($goal->endsWhenMet())->toBeFalse();
});

it('meets a size goal on growing to it, and stars the seconds left then', function (): void {
    $goal = new Goal(GoalKind::Size, 60, 20.0, 35.0, size: 2);
    $level = corner($goal);
    $grown = ate($level, ...array_fill(0, 4, PropKind::Bench));

    expect($goal->met($level, ate($level, ...array_fill(0, 10, PropKind::Cone))))->toBeFalse()
        ->and($goal->met($level, $grown))->toBeTrue()
        ->and($goal->stars($level, $grown, 19))->toBe(1)
        ->and($goal->stars($level, $grown, 20))->toBe(2)
        ->and($goal->stars($level, $grown, 35))->toBe(3)
        ->and($goal->endsWhenMet())->toBeTrue();
});

it('meets a landmark goal only when the landmark goes down', function (): void {
    $goal = new Goal(GoalKind::Landmark, 90, 15.0, 30.0, landmark: PropKind::BusShelter);
    $level = corner($goal);

    expect($goal->met($level, ate($level, ...array_fill(0, 4, PropKind::Bench))))->toBeFalse()
        ->and($goal->met($level, ate($level, PropKind::BusShelter)))->toBeTrue()
        ->and($goal->stars($level, ate($level, PropKind::BusShelter), 31))->toBe(3)
        ->and($goal->landmarkTier($level)?->number)->toBe(3);
});

it('shows how far the round has come toward each kind of goal', function (): void {
    $eat = new Goal(GoalKind::Eat, 60, 0.65, 0.9, share: 0.5);
    $size = new Goal(GoalKind::Size, 60, 20.0, 35.0, size: 3);
    $landmark = new Goal(GoalKind::Landmark, 90, 15.0, 30.0, landmark: PropKind::BusShelter);
    $level = corner();
    $cones = ate($level, ...array_fill(0, 8, PropKind::Cone));

    expect($eat->progress($level, $cones))->toBe(0.5)
        ->and($eat->status($level, $cones))->toBe('25% / 50%')
        ->and($size->progress($level, $cones))->toBe(1600 / 6000)
        ->and($size->status($level, $cones))->toBe('SIZE 1 / 3')
        ->and($landmark->progress($level, $cones))->toBe(1600 / 6000)
        ->and($landmark->status($level, $cones))->toBe('NEEDS SIZE 3')
        ->and($landmark->status($level, ate($level, ...array_fill(0, 8, PropKind::Bench))))->toBe('SWALLOW IT!')
        ->and($landmark->progress($level, ate($level, ...array_fill(0, 8, PropKind::Bench))))->toBe(0.95)
        ->and($landmark->progress($level, ate($level, PropKind::BusShelter)))->toBe(1.0);
});

it('says each goal and what each star takes', function (): void {
    expect(new Goal(GoalKind::Eat, 60, 0.65, 0.9, share: 0.4)->sentence())->toBe('Eat 40% of the block')
        ->and(new Goal(GoalKind::Eat, 60, 0.65, 0.9, share: 0.4)->starRules())->toBe([1 => '40%', 2 => '65%', 3 => '90%'])
        ->and(new Goal(GoalKind::Size, 60, 20.0, 35.0, size: 2)->sentence())->toBe('Grow to size 2')
        ->and(new Goal(GoalKind::Size, 60, 20.0, 35.0, size: 2)->starRules())->toBe([1 => 'In time', 2 => '0:20 left', 3 => '0:35 left'])
        ->and(new Goal(GoalKind::Landmark, 90, 15.0, 30.0, landmark: PropKind::BusShelter)->sentence())->toBe('Eat the bus shelter')
        ->and(Goal::percent(0.399, floor: true))->toBe('39%');
});
