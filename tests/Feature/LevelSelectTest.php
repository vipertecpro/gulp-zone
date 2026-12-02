<?php

declare(strict_types=1);

use App\Game\Campaign;
use App\Game\NodeState;
use App\Game\PathNode;
use App\NativeComponents\LevelSelect;
use App\NativeComponents\Play;
use App\Scenes\HomeScene;
use App\Services\ProfileRepository;
use Native\Mobile\Edge\Transition;
use Native\Mobile\Testing\Native;
use Vipertecpro\Game3d\Scene;

/** @param  array<string, int>  $stars  level id => best stars in Levels */
function won(array $stars): void
{
    foreach ($stars as $level => $count) {
        resolve(ProfileRepository::class)->recordStars($level, $count);
    }
}

/** Every level before Sunset Square cleared with a star. */
function all_but_the_last(): void
{
    won(array_fill_keys(array_slice(resolve(Campaign::class)->levels, 0, 4), 1));
}

it('shows a new player the path with only the first level open, and it next up', function (): void {
    $screen = Native::test(LevelSelect::class)
        ->assertSee('LEVELS')
        ->assertSee('0/15')
        ->assertSee('NEXT UP')
        ->assertSee('Cone Corner');
    $path = $screen->instance();
    assert($path instanceof LevelSelect);
    $nodes = $path->nodes();

    expect($nodes)->toHaveCount(5)
        ->and($nodes[0]->state)->toBe(NodeState::Open)
        ->and($nodes[0]->current)->toBeTrue()
        ->and(array_unique(array_map(fn (PathNode $node): NodeState => $node->state, array_slice($nodes, 1)), SORT_REGULAR))->toBe([NodeState::Locked]);
});

it('winds the path up the screen three to a row, the short top row kept over the climb', function (): void {
    $rows = LevelSelect::rows(resolve(Campaign::class)->nodes(['cone-corner' => 3, 'park-ring' => 2, 'hydrant-lanes' => 1]));

    expect(array_map(fn (array $row): array => array_map(fn (?PathNode $node): ?int => $node?->number, $row['nodes']), $rows))->toBe([[null, 5, 4], [1, 2, 3]])
        ->and(array_column($rows, 'climb'))->toBe([null, 'right'])
        ->and(array_column($rows, 'lit'))->toBe([false, true]);
});

it('shows the stars won and the next level to play', function (): void {
    won(['cone-corner' => 3, 'park-ring' => 2]);

    Native::test(LevelSelect::class)
        ->assertSee('5/15')
        ->assertSee('Hydrant Lanes')
        ->assertSee('Level 1, Cone Corner, 3 of 3 stars')
        ->assertSee('Level 3, Hydrant Lanes, next to play')
        ->assertSee('Level 4, Old Town Square, locked');
});

it('shows the same world as Home, dimmed, and lifts the night as it shows', function (): void {
    $screen = Native::test(LevelSelect::class)
        ->call('onReady', '{}')
        ->assertNativeCalled('Game3d.Commands', fn (array $params): bool => sent($params, ['cmd' => 'fade', 'over' => config()->float('gulp.home.reveal')])
            && sent($params, ['cmd' => 'tween', 'id' => LevelSelect::Pop]));
    $path = $screen->instance();
    assert($path instanceof LevelSelect);

    expect(Scene::hash($path->world()->toArray()))->toBe(Scene::hash(resolve(HomeScene::class)->build()->toArray()));
});

it('opens a level\'s goal card on a tap: its goal, time, stars and tip', function (): void {
    Native::test(LevelSelect::class)
        ->call('pick', 'cone-corner')
        ->assertSet('selected', 'cone-corner')
        ->assertSee('LEVEL 1')
        ->assertSee('Grow to size 2')
        ->assertSee('1:00 on the clock')
        ->assertSee('In time')
        ->assertSee('0:20 left')
        ->assertSee('0:35 left')
        ->assertSee('Drag anywhere to steer the hole.')
        ->assertSee('PLAY')
        ->assertNativeCalled('Game3d.Sound', fn (array $params): bool => $params['file'] === 'sfx/select_001.ogg')
        ->call('closeCard')
        ->assertSet('selected', null);
});

it('says what opens a locked level, and will not play it', function (): void {
    Native::test(LevelSelect::class)
        ->call('pick', 'old-town-square')
        ->assertSee('Grow to size 4')
        ->assertSee('4:30 on the clock')
        ->assertSee('Win a star on level 3 to open it.')
        ->call('play')
        ->assertSet('going', null)
        ->assertNoNavigation()
        ->call('pick', 'nowhere')
        ->assertSet('selected', 'old-town-square');
});

it('plays a district under night: night falls over the city, then its round opens', function (): void {
    Native::test(LevelSelect::class)
        ->call('pick', 'cone-corner')
        ->call('play')
        ->assertSet('going', 'cone-corner')
        ->assertSet('selected', null)
        ->assertNoNavigation()
        ->assertNativeCalled('Game3d.Commands', fn (array $params): bool => sent($params, ['cmd' => 'fade', 'color' => '#0b0e26', 'over' => 0.35]))
        ->assertNativeCalled('Game3d.Sound', fn (array $params): bool => $params['file'] === 'sfx/confirmation_001.ogg')
        ->call('onFade', (string) json_encode(['to' => 0]))
        ->assertNoNavigation()
        ->call('onFade', (string) json_encode(['to' => 1]))
        ->assertNavigatedTo('/play')
        ->assertTransition(Transition::Fade)
        ->followNavigation()
        ->assertScreen(Play::class)
        ->assertSet('mode', 'levels')
        ->assertSet('level', 'cone-corner');
});

it('plays Sunset Square at once: it is this very world, as a round from Home is', function (): void {
    all_but_the_last();

    $screen = Native::test(LevelSelect::class)
        ->call('pick', 'sunset-square')
        ->call('play')
        ->assertNavigatedTo('/play')
        ->assertTransition(Transition::Fade)
        ->assertNativeNotCalled('Game3d.Commands');

    expect($screen->navigationIntent()?->data)->toBe(['level' => 'sunset-square']);
});

it('closes the card on the phone\'s back, then goes back Home', function (): void {
    Native::test(LevelSelect::class)
        ->call('pick', 'cone-corner')
        ->call('onBackPressed')
        ->assertSet('selected', null)
        ->assertNoNavigation()
        ->call('onBackPressed')
        ->assertWentBack()
        ->assertTransition(Transition::Fade);
});
