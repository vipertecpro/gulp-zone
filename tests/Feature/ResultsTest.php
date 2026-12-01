<?php

declare(strict_types=1);

use App\Game\Mode;
use App\Game\RoundSummary;
use App\NativeComponents\Results;
use App\Scenes\HomeScene;
use Illuminate\Support\Collection;
use Native\Mobile\Edge\Transition;
use Native\Mobile\Testing\Native;
use Native\Mobile\Testing\TestableComponent;

/**
 * @param  list<string>  $unlocks
 * @return array{summary: array<string, mixed>}
 */
function round_over(int $score = 4800, int $stars = 2, int $best = 3000, int $levelBefore = 1, int $levelAfter = 1, array $unlocks = [], bool $cleared = false, int $bonus = 0, Mode $mode = Mode::Timed): array
{
    return ['summary' => new RoundSummary($mode, $score, $bonus, $stars, $mode === Mode::Timed ? 90 : 133, $cleared, $best, 505, 40, $score, $levelBefore, $levelAfter, $unlocks)->toArray()];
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

    expect($results->world()->toArray())->toBe(resolve(HomeScene::class)->build()->toArray());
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
