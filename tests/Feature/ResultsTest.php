<?php

declare(strict_types=1);

use App\Game\Mode;
use App\Game\RoundSummary;
use App\NativeComponents\Results;
use App\Scenes\HomeScene;
use App\Scenes\Worlds;
use App\Services\ProfileRepository;
use Illuminate\Support\Collection;
use Native\Mobile\Edge\Transition;
use Native\Mobile\Testing\Native;
use Native\Mobile\Testing\TestableComponent;
use Vipertecpro\Game3d\Scene;

/**
 * @param  list<string>  $unlocks
 * @return array{summary: array<string, mixed>}
 */
function round_over(int $score = 4800, int $stars = 2, int $best = 3000, int $levelBefore = 1, int $levelAfter = 1, array $unlocks = [], bool $cleared = false, int $bonus = 0, Mode $mode = Mode::Timed): array
{
    return ['summary' => new RoundSummary($mode, 'sunset-square', $score, $bonus, $stars, $mode === Mode::Timed ? 90 : 133, $cleared, $best, 505, 40, $score, $levelBefore, $levelAfter, $unlocks)->toArray()];
}

/**
 * Every command of every batch sent to the engine, in order.
 *
 * @return Collection<int, array<mixed>>
 */
function commands_sent(TestableComponent $screen): Collection
{
    return collect($screen->bridge()->callsTo('Game3d.Commands'))
        ->flatMap(fn (mixed $call): array => is_array($call) && is_array($call['params'] ?? null) ? commands($call['params'])->all() : []);
}

it('shows the round it was handed over the same world, dimmed', function (): void {
    $screen = Native::test(Results::class, data: round_over())
        ->assertSee("TIME'S UP!")
        ->assertSee('Timed · 1:30')
        ->assertSee('SCORE')
        ->assertSee('NEW BEST!')
        ->assertSee('+4,800 XP')
        ->assertSee('LEVEL 1')
        ->assertSee('PLAY AGAIN')
        ->assertDontSee('LEVEL UP!');
    $results = $screen->instance();
    assert($results instanceof Results);

    expect(Scene::hash($results->world()->toArray()))->toBe(Scene::hash(resolve(HomeScene::class)->build()->toArray()));
});

it('counts the score up with a thousands comma, as the other screens write it', function (): void {
    $scoreComma = fn (array $node): bool => data_get($node, 'props.text') === ',' && data_get($node, 'props.font_size') === 56.0;

    Native::test(Results::class, data: round_over(score: 2000))->assertElement('text', $scoreComma);
    Native::test(Results::class, data: round_over(score: 950))->assertMissingElement('text', $scoreComma);
});

it('says how a Solo clear went, with its bonus, and keeps the best when it was not beaten', function (): void {
    Native::test(Results::class, data: round_over(score: 2000, best: 9000, cleared: true, bonus: 4700, mode: Mode::Solo))
        ->assertSee('CLEARED!')
        ->assertSee('Solo · cleared in 2:13')
        ->assertSee('including 4,700 for the time left')
        ->assertSee('BEST 9,000')
        ->assertDontSee('NEW BEST!');
});

it('plays the tally once in the engine: the stars with their sounds, the count-ups and the XP fill', function (): void {
    $screen = Native::test(Results::class, data: round_over(stars: 2))
        ->call('onReady', '{}')
        ->call('onReady', '{}')
        ->assertNativeCalledTimes('Game3d.Commands', 1);
    $commands = commands_sent($screen);
    $tweens = $commands->where('cmd', 'tween')->keyBy('id');

    expect($tweens->keys()->all())->toBe([Results::Star.'1', Results::Star.'2', Results::Score, Results::Best, Results::Coins, Results::Xp])
        ->and($tweens->pluck('entity')->filter()->all())->toBe([])
        ->and($tweens[Results::Xp]['report'] ?? true)->toBeTrue()
        ->and(data_get($commands->firstWhere('cmd', 'sequence'), 'steps'))->toHaveCount(2);
});

it('pops LEVEL UP with a reward\'s sound and buzz, then fills the bar again from the new level', function (): void {
    $screen = Native::test(Results::class, data: round_over(levelBefore: 2, levelAfter: 4))
        ->assertSee('LEVEL 2')
        ->assertSee('LEVEL 4')
        ->assertSee('LEVEL UP!')
        ->call('onReady', '{}')
        ->call('onTween', (string) json_encode(['id' => Results::LevelUp]))
        ->assertNativeCalled('Game3d.Sound', fn (array $params): bool => $params['file'] === 'sfx/confirmation_004.ogg')
        ->assertNativeCalled('Device.Vibrate')
        ->call('onTween', (string) json_encode(['id' => Results::Refill]))
        ->assertSet('revealing', false);

    expect(commands_sent($screen)->where('cmd', 'tween')->pluck('id')->all())->toContain(Results::LevelUp, Results::Refill);
});

it('reveals a skin the level-up unlocked once the bar is full, and closes the card', function (): void {
    Native::test(Results::class, data: round_over(levelBefore: 2, levelAfter: 3, unlocks: ['monster-mouth']))
        ->call('onReady', '{}')
        ->call('onTween', (string) json_encode(['id' => Results::Xp]))
        ->assertSet('revealing', false)
        ->call('onTween', (string) json_encode(['id' => Results::Refill]))
        ->assertSet('revealing', true)
        ->assertSee('NEW SKIN!')
        ->assertSee('Monster Mouth')
        ->assertSee('Unlocked on your way to level 3.')
        ->assertNativeCalled('Game3d.Commands', fn (array $params): bool => commands($params)->contains('id', Results::Reveal))
        ->call('closeReveal')
        ->assertSet('revealing', false)
        ->call('onTween', (string) json_encode(['id' => Results::Refill]))
        ->assertSet('revealing', false);
});

it('plays again in place: night, the world put back, then a new round', function (): void {
    Native::test(Results::class, data: round_over())
        ->call('playAgain')
        ->assertSet('leaving', 'again')
        ->assertNoNavigation()
        ->call('onFade', (string) json_encode(['to' => 1]))
        ->assertNativeCalled('Game3d.Commands', fn (array $params): bool => sent($params, ['cmd' => 'scene.reset']))
        ->assertReplacedWith('/play')
        ->assertTransition(Transition::Fade);
});

it('goes Home under night, on the button and on the phone\'s back', function (string $how): void {
    Native::test(Results::class, data: round_over())
        ->call($how)
        ->assertSet('leaving', 'home')
        ->call('onFade', (string) json_encode(['to' => 1]))
        ->assertWentBack();
})->with(['home', 'onBackPressed']);

it('opens with nothing earned when no round was handed over', function (): void {
    Native::test(Results::class)
        ->assertSee('BEST 0')
        ->assertSee('+0 XP')
        ->call('onReady', '{}')
        ->assertSet('tallied', true);
});

/** @return array{summary: array<string, mixed>} a Levels round on `$level` */
function level_over(string $level, int $stars, int $percent = 70, bool $opened = false, int $seconds = 36): array
{
    return ['summary' => new RoundSummary(Mode::Levels, $level, 3600, 0, $stars, $seconds, $stars > 0, 0, 189, 0, 870, 1, 2, [], $percent, $opened)->toArray()];
}

it('shows a level cleared over its own world: the stars, the goal met, the next level opening and Next level', function (): void {
    resolve(ProfileRepository::class)->recordStars('cone-corner', 2);
    $screen = Native::test(Results::class, data: level_over('cone-corner', 2, opened: true))
        ->assertSee('LEVEL CLEAR!')
        ->assertSee('Level 1 · Cone Corner')
        ->assertSee('Grow to size 2 · 0:24 to spare')
        ->assertSee('LEVEL 2 UNLOCKED')
        ->assertSee('NEXT LEVEL')
        ->assertSee('RETRY')
        ->assertSee('LEVELS')
        ->assertDontSee('PLAY AGAIN');
    $results = $screen->instance();
    assert($results instanceof Results);

    expect(Scene::hash($results->world()->toArray()))->toBe(Scene::hash(resolve(Worlds::class)->world('cone-corner')->toArray()))
        ->and($results->next())->toBe('park-ring');
});

it('goes on to the next level under night, its world loading there, nothing put back here', function (): void {
    resolve(ProfileRepository::class)->recordStars('cone-corner', 1);
    $screen = Native::test(Results::class, data: level_over('cone-corner', 1, opened: true))
        ->call('nextLevel')
        ->assertSet('leaving', 'next')
        ->assertNoNavigation()
        ->call('onFade', (string) json_encode(['to' => 1]))
        ->assertReplacedWith('/play')
        ->assertTransition(Transition::Fade);

    expect($screen->navigationIntent()?->data)->toBe(['level' => 'park-ring'])
        ->and(commands_sent($screen)->where('cmd', 'scene.reset'))->toBeEmpty();
});

it('retries a level in place: the world put back, the same level again', function (): void {
    resolve(ProfileRepository::class)->recordStars('cone-corner', 1);
    $screen = Native::test(Results::class, data: level_over('cone-corner', 1))
        ->call('playAgain')
        ->call('onFade', (string) json_encode(['to' => 1]))
        ->assertNativeCalled('Game3d.Commands', fn (array $params): bool => sent($params, ['cmd' => 'scene.reset']))
        ->assertReplacedWith('/play');

    expect($screen->navigationIntent()?->data)->toBe(['level' => 'cone-corner']);
});

it('goes back to the path from a district, leaving its world to be replaced', function (): void {
    $screen = Native::test(Results::class, data: level_over('cone-corner', 1))
        ->call('home')
        ->call('onFade', (string) json_encode(['to' => 1]))
        ->assertWentBack();

    expect(commands_sent($screen)->where('cmd', 'scene.reset'))->toBeEmpty();
});

it('shows a failed level: out of time, no next level, Retry first', function (): void {
    resolve(ProfileRepository::class)->recordStars('cone-corner', 1);

    Native::test(Results::class, data: level_over('park-ring', 0, percent: 9))
        ->assertSee('OUT OF TIME')
        ->assertSee('Level 2 · Park Ring')
        ->assertSee('Grow to size 2 · the clock ran out')
        ->assertDontSee('NEXT LEVEL')
        ->assertDontSee('UNLOCKED')
        ->assertSee('RETRY')
        ->call('nextLevel')
        ->assertSet('leaving', null);
});

it('says how much time a level was cleared with', function (): void {
    resolve(ProfileRepository::class)->recordStars('cone-corner', 1);
    resolve(ProfileRepository::class)->recordStars('park-ring', 2);

    Native::test(Results::class, data: level_over('park-ring', 2, seconds: 33))
        ->assertSee('Grow to size 2 · 0:17 to spare')
        ->assertSee('NEXT LEVEL');
});
