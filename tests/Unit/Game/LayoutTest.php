<?php

declare(strict_types=1);

use App\Game\Layout;

it('lays a line from end to end, evenly, with one point at its start', function (): void {
    expect(Layout::line([0.0, 6.0], [0.0, 0.0], 4))->toBe([[0.0, 6.0, 0.0], [0.0, 4.0, 0.0], [0.0, 2.0, 0.0], [0.0, 0.0, 0.0]])
        ->and(Layout::line([1.0, 2.0], [9.0, 9.0], 1, 90.0))->toBe([[1.0, 2.0, 90.0]]);
});

it('lays a ring from its start angle, facing in, out or one way', function (): void {
    $in = Layout::ring([0.0, 0.0], 2.0, 4, 0.0, 'in');
    $out = Layout::ring([10.0, 0.0], 1.0, 2, 90.0, 'out');

    expect($in)->toBe([[2.0, 0.0, 270.0], [0.0, 2.0, 180.0], [-2.0, 0.0, 90.0], [0.0, -2.0, 0.0]])
        ->and($out)->toBe([[10.0, 1.0, 0.0], [10.0, -1.0, 180.0]])
        ->and(Layout::ring([0.0, 0.0], 1.0, 1, 0.0, 45.0))->toBe([[1.0, 0.0, 45.0]]);
});

it('lays a grid round its middle, row by row from the lowest z', function (): void {
    expect(Layout::grid([4.0, 8.0], 2, 2, [1.0, 2.0], 270.0))->toBe([[3.5, 7.0, 270.0], [4.5, 7.0, 270.0], [3.5, 9.0, 270.0], [4.5, 9.0, 270.0]]);
});

it('rounds to the centimetre and the degree, so a file always lays out the same city', function (): void {
    expect(Layout::ring([0.0, 0.0], 8.5, 8, 22.5)[0])->toBe([7.85, 3.25, 0.0])
        ->and(Layout::line([0.0, 0.0], [1.0, 0.0], 3, -90.0)[1])->toBe([0.5, 0.0, 270.0]);
});

it('refuses an empty line', function (): void {
    Layout::line([0.0, 0.0], [1.0, 1.0], 0);
})->throws(InvalidArgumentException::class, 'at least one point');

it('refuses an empty grid', function (): void {
    Layout::grid([0.0, 0.0], 0, 3, [1.0, 1.0]);
})->throws(InvalidArgumentException::class, 'at least one point');

it('refuses a ring facing a way it does not know', function (): void {
    Layout::ring([0.0, 0.0], 1.0, 3, 0.0, 'sideways');
})->throws(InvalidArgumentException::class, "faces 'in', 'out' or a yaw");
