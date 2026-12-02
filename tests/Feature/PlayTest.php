<?php

declare(strict_types=1);

use App\Game\Campaign;
use App\Game\Level;
use App\Game\Mode;
use App\Game\Skin;
use App\Models\LevelResult;
use App\NativeComponents\Play;
use App\Scenes\CityScene;
use App\Scenes\HoleMarks;
use App\Scenes\HoleRig;
use App\Scenes\HomeScene;
use App\Scenes\RoundStage;
use App\Scenes\Worlds;
use App\Services\ProfileRepository;
use Native\Mobile\Edge\Transition;
use Native\Mobile\Testing\Native;
use Vipertecpro\Game3d\Scene;

function fell(string $id): string
{
    return (string) json_encode(['a' => HoleRig::Bottom, 'b' => $id, 'speed' => 3.0, 'at' => [0, -5, 20]]);
}

function tick(int $count): string
{
    return (string) json_encode(['id' => RoundStage::Clock, 'count' => $count]);
}

it('flies the camera down from Home\'s orbit to the hole, then wakes the hole and starts the clock as it lands', function (): void {
    Native::test(Play::class)
        ->call('onReady', '{}')
        ->call('onReady', '{}')
        ->assertNativeCalledTimes('Game3d.Commands', 1)
        ->assertNativeCalled('Game3d.Commands', fn (array $params): bool => sent($params, ['cmd' => 'camera.orbit', 'target' => HoleRig::Hole, 'spin' => 0, 'transition' => 1.2])
            && sent($params, ['cmd' => 'look', 'vignette' => false])
            && sent($params, ['cmd' => 'sequence', 'id' => RoundStage::Start]))
        ->assertNativeCalled('Game3d.Commands', function (array $params): bool {
            $sequence = commands($params)->firstWhere('cmd', 'sequence') ?? [];
            $steps = is_array($sequence['steps'] ?? null) ? $sequence['steps'] : [];
            $landing = is_array($steps[0] ?? null) ? $steps[0] : [];
            $timer = commands($landing)->firstWhere('cmd', 'timer') ?? [];

            return ($landing['at'] ?? null) === 1.2
                && sent($landing, ['cmd' => 'control', 'enabled' => true])
                && sent($landing, ['cmd' => 'timer', 'id' => RoundStage::Clock, 'repeat' => 90])
                && ! array_key_exists('clock', $timer);
        });
});

it('turns the hole\'s stick on whole as it lands, and opens the window over the hole', function (): void {
    $stick = resolve(CityScene::class)->stick(resolve(Level::class)->ladder->first());

    Native::test(Play::class)
        ->call('onReady', '{}')
        ->assertNativeCalled('Game3d.Commands', fn (array $params): bool => sent($params, ['cmd' => 'entity', 'id' => HoleMarks::Window])
            && sent($params, ['cmd' => 'attach', 'entity' => HoleMarks::Window, 'to' => HoleRig::Hole]))
        ->assertNativeCalled('Game3d.Commands', function (array $params) use ($stick): bool {
            $sequence = commands($params)->firstWhere('cmd', 'sequence') ?? [];
            $steps = is_array($sequence['steps'] ?? null) ? $sequence['steps'] : [];
            $landing = is_array($steps[0] ?? null) ? $steps[0] : [];
            $turn = commands($landing)->firstWhere('cmd', 'control')['turn'] ?? null;

            return sent($landing, ['cmd' => 'control', 'entity' => HoleRig::Hole, 'radius' => $stick['radius'], 'bounds' => $stick['bounds'], 'camera' => true, 'enabled' => true])
                && is_numeric($turn) && abs($turn - $stick['turn']) < 0.001;
        });
});

it('shows the marks and tips the camera up while anything too big covers the hole, and only then', function (): void {
    $cover = fn (string $by, string $entity, bool $on): string => (string) json_encode(['name' => HoleMarks::Cover, 'data' => ['entity' => $entity, 'by' => $by, 'on' => $on]]);
    $tipped = resolve(CityScene::class)->framing(resolve(Level::class)->ladder->first(), true);

    Native::test(Play::class)
        ->call('onCustom', $cover('sight', 'shop-0', true))
        ->assertSet('covers', ['sight:shop-0'])
        ->assertNativeCalled('Game3d.Commands', fn (array $params): bool => sent($params, ['cmd' => 'label', 'id' => HoleMarks::Arrow, 'text' => '▲', 'turn' => 'yaw'])
            && sent($params, ['cmd' => 'label', 'id' => HoleMarks::Outline, 'text' => '○'])
            && sent($params, ['cmd' => 'tween', 'id' => 'camera-cover', 'to' => $tipped]))
        ->call('onCustom', $cover('mouth', 'shop-0', true))
        ->call('onCustom', $cover('sight', 'shop-0', false))
        ->assertSet('covers', ['mouth:shop-0'])
        ->assertNativeCalledTimes('Game3d.Commands', 1)
        ->call('onCustom', $cover('mouth', 'shop-0', false))
        ->assertSet('covers', [])
        ->assertNativeCalled('Game3d.Commands', fn (array $params): bool => sent($params, ['cmd' => 'label', 'id' => HoleMarks::Arrow, 'text' => '']))
        ->call('onCustom', (string) json_encode(['name' => 'other', 'data' => []]))
        ->assertNativeCalledTimes('Game3d.Commands', 2);
});

it('forgets what covered the hole once the hole grows big enough to swallow it', function (): void {
    $screen = Native::test(Play::class)
        ->call('onCustom', (string) json_encode(['name' => HoleMarks::Cover, 'data' => ['entity' => 'bench-0', 'by' => 'sight', 'on' => true]]));
    foreach (range(1, 9) as $index) {
        $screen->call('onCollision', fell('bench-'.$index));
    }
    $screen->assertSet('tier', 2)
        ->assertSet('covers', [])
        ->assertNativeCalled('Game3d.Commands', fn (array $params): bool => sent($params, ['cmd' => 'label', 'id' => HoleMarks::Outline, 'text' => ''])
            && sent($params, ['cmd' => 'body.set', 'entity' => HoleMarks::Sight]));
});

it('shows the same world as Home, so the city never reloads', function (): void {
    $screen = Native::test(Play::class)->instance();
    assert($screen instanceof Play);

    expect(Scene::hash($screen->world()->toArray()))->toBe(Scene::hash(resolve(HomeScene::class)->build()->toArray()));
});

it('scores a thing that reached the bottom of the shaft, once, and pops the score', function (): void {
    Native::test(Play::class)
        ->call('onCollision', fell('cone-0'))
        ->assertSet('basePoints', 200)
        ->assertSet('score', 200)
        ->assertSet('gained', 200)
        ->assertSet('left', 203)
        ->assertSee('+200')
        ->assertNativeCalled('Game3d.Commands', fn (array $params): bool => sent($params, ['cmd' => 'tween', 'id' => RoundStage::Swallow]))
        ->call('onCollision', fell('cone-0'))
        ->assertSet('basePoints', 200);
});

it('shows the combo, and pops it as its multiplier steps up', function (): void {
    Native::test(Play::class)
        ->call('onCollision', fell('cone-0'))
        ->assertDontSee('COMBO')
        ->call('onCollision', fell('cone-1'))
        ->assertSet('multiplier', 2)
        ->assertSee('×2')
        ->assertSee('COMBO')
        ->assertNativeCalled('Game3d.Commands', fn (array $params): bool => sent($params, ['cmd' => 'tween', 'id' => RoundStage::Combo, 'ease' => 'outBack']));
});

it('ignores collisions that are not with the bottom sensor, and ids it does not know', function (): void {
    Native::test(Play::class)
        ->call('onCollision', (string) json_encode(['a' => 'car-0', 'b' => 'cone-0']))
        ->call('onCollision', fell('rocket-9'))
        ->call('onCollision', 'not json')
        ->assertSet('basePoints', 0);
});

it('grows a size once the base points reach it, pops the size badge and dips the music', function (): void {
    $screen = Native::test(Play::class);
    foreach (range(0, 9) as $index) {
        $screen->call('onCollision', fell('bench-'.$index));
    }
    $screen->assertSet('basePoints', 7500)
        ->assertSet('tier', 2)
        ->assertNativeCalled('Game3d.Commands', fn (array $params): bool => sent($params, ['cmd' => 'tween', 'id' => RoundStage::Grow]))
        ->assertNativeCalled('Game3d.Commands', fn (array $params): bool => sent($params, ['cmd' => 'mix', 'duck' => ['db' => -8, 'attack' => 0.05, 'hold' => 0.6, 'release' => 0.5]]));
});

it('plays the music quieter in a round, and stops and starts it from Pause\'s switch', function (): void {
    Native::test(Play::class)
        ->call('onReady', '{}')
        ->assertNativeCalled('Game3d.Audio', fn (array $params): bool => $params === ['effects' => 1, 'music' => 0.45])
        ->assertNativeCalled('Game3d.Music', fn (array $params): bool => $params === ['action' => 'play', 'folder' => 'music', 'fade' => 1.5, 'crossfade' => 3])
        ->call('pause')
        ->call('toggleSetting', 'music')
        ->assertNativeCalled('Game3d.Music', fn (array $params): bool => $params === ['action' => 'stop'])
        ->assertNativeCalled('Game3d.Audio', fn (array $params): bool => $params === ['effects' => 1])
        ->call('toggleSetting', 'music')
        ->assertNativeCalledTimes('Game3d.Music', 3);

    expect(resolve(ProfileRepository::class)->load()->fresh()?->music)->toBeTrue();
});

it('counts a Timed round down, hurries its last seconds, and ends it at zero', function (): void {
    Native::test(Play::class)
        ->assertSet('mode', 'timed')
        ->assertSee('1:30')
        ->call('onTimer', tick(30))
        ->assertSet('elapsed', 30)
        ->assertSee('1:00')
        ->call('onTimer', tick(85))
        ->assertSee('0:05')
        ->call('onTimer', tick(90))
        ->assertSet('over', true)
        ->assertSee("TIME'S UP!")
        ->assertNativeCalled('Game3d.Commands', fn (array $params): bool => sent($params, ['cmd' => 'control', 'enabled' => false])
            && sent($params, ['cmd' => 'timer', 'id' => RoundStage::Results, 'clock' => 'seen']));
});

it('banks the round once it ends, then opens Results with it, rising from the bottom', function (): void {
    $screen = Native::test(Play::class)
        ->call('onCollision', fell('cone-0'))
        ->call('onTimer', tick(90))
        ->call('onTimer', tick(91));

    $profile = resolve(ProfileRepository::class)->load()->fresh();
    $result = LevelResult::query()->sole();

    expect($profile?->coins)->toBe(50)
        ->and($profile?->xp)->toBe(200)
        ->and($result->mode)->toBe(Mode::Timed)
        ->and($result->best_score)->toBe(200)
        ->and($screen->get('summary'))->toMatchArray(['mode' => 'timed', 'level' => 'sunset-square', 'score' => 200, 'percent' => 0, 'coins' => 50, 'xpBefore' => 0, 'xp' => 200, 'levelBefore' => 1, 'levelAfter' => 1, 'best' => 0, 'opened' => false]);

    $screen->call('onTimer', (string) json_encode(['id' => RoundStage::Results, 'count' => 1, 'last' => true]))
        ->assertReplacedWith('/results')
        ->assertTransition(Transition::FadeFromBottom);
});

it('counts a Solo round up, with what is left, and ends it as soon as the city is clear', function (): void {
    resolve(ProfileRepository::class)->chooseMode(Mode::Solo);

    Native::test(Play::class)
        ->assertSet('mode', 'solo')
        ->assertSee('0:00')
        ->assertSee('204 LEFT')
        ->call('onTimer', tick(64))
        ->assertSee('1:04')
        ->set('left', 1)
        ->call('onCollision', fell('cone-0'))
        ->assertSet('over', true)
        ->assertSet('cleared', true)
        ->assertSet('bonus', 11_600)
        ->assertSee('CLEARED!');

    expect(LevelResult::query()->sole()->best_score)->toBe(11_800);
});

it('ends a Solo round that never cleared at its limit', function (): void {
    resolve(ProfileRepository::class)->chooseMode(Mode::Solo);

    Native::test(Play::class)
        ->call('onTimer', tick(179))
        ->assertSet('over', false)
        ->call('onTimer', tick(180))
        ->assertSet('over', true)
        ->assertSet('cleared', false)
        ->assertSet('bonus', 0);
});

it('freezes the world under Pause, and lets it run again on Resume', function (): void {
    Native::test(Play::class)
        ->call('onReady', '{}')
        ->call('pause')
        ->assertSet('paused', true)
        ->assertSee('RESUME')
        ->assertNativeCalled('Game3d.Commands', fn (array $params): bool => sent($params, ['cmd' => 'pause', 'paused' => true]))
        ->assertNativeCalled('Game3d.Sound', fn (array $params): bool => $params['file'] === 'sfx/select_001.ogg')
        ->call('resume')
        ->assertSet('paused', false)
        ->assertNativeCalled('Game3d.Commands', fn (array $params): bool => sent($params, ['cmd' => 'pause', 'paused' => false]));
});

it('turns sound, music and haptics over from Pause\'s switches, saved and applied at once', function (): void {
    Native::test(Play::class)
        ->call('onReady', '{}')
        ->call('pause')
        ->assertSee('Sound, on')
        ->call('toggleSetting', 'sound')
        ->assertSee('Sound, off')
        ->assertNativeCalled('Game3d.Audio', fn (array $params): bool => $params === ['effects' => 0, 'music' => 0.45])
        ->call('toggleSetting', 'haptics')
        ->assertSee('Haptics, off');

    $settings = resolve(ProfileRepository::class)->load()->fresh()?->settings();
    expect($settings?->sound)->toBeFalse()
        ->and($settings?->haptics)->toBeFalse()
        ->and($settings?->music)->toBeTrue();
});

it('plays the round in the player\'s skin', function (): void {
    $repository = resolve(ProfileRepository::class);
    $repository->unlockSkin('star-vortex');
    $repository->equipSkin('star-vortex');

    Native::test(Play::class)
        ->call('onReady', '{}')
        ->assertNativeCalled('Game3d.Commands', fn (array $params): bool => sent($params, ['cmd' => 'material', 'entity' => HoleRig::Shaft, 'set' => ['baseColor' => Skin::StarVortex->inner()]]));
});

it('pauses on the phone\'s back and when the app goes to the background', function (): void {
    Native::test(Play::class)
        ->call('onReady', '{}')
        ->call('onBackPressed')
        ->assertSet('paused', true)
        ->call('onBackPressed')
        ->assertSet('paused', false)
        ->call('onLifecycle', (string) json_encode(['phase' => 'background']))
        ->assertSet('paused', true)
        ->assertNoNavigation();
});

it('restarts under night: the world put back, then a new round in place', function (): void {
    Native::test(Play::class)
        ->call('onReady', '{}')
        ->call('pause')
        ->call('restart')
        ->assertSet('leaving', 'again')
        ->assertSet('paused', false)
        ->assertNativeCalled('Game3d.Commands', fn (array $params): bool => sent($params, ['cmd' => 'fade', 'color' => '#0b0e26', 'over' => 0.35]))
        ->call('onFade', (string) json_encode(['to' => 0]))
        ->assertNoNavigation()
        ->call('onFade', (string) json_encode(['to' => 1]))
        ->assertNativeCalled('Game3d.Commands', fn (array $params): bool => sent($params, ['cmd' => 'pause', 'paused' => false]) && sent($params, ['cmd' => 'scene.reset']))
        ->assertReplacedWith('/play')
        ->assertTransition(Transition::Fade);
});

it('goes Home under night, with the world put back for the menu', function (): void {
    Native::test(Play::class)
        ->call('onReady', '{}')
        ->call('pause')
        ->call('home')
        ->call('onFade', (string) json_encode(['to' => 1]))
        ->assertNativeCalled('Game3d.Commands', fn (array $params): bool => sent($params, ['cmd' => 'scene.reset']))
        ->assertWentBack();
});

it('plays itself when autoplay is on: off to the nearest cone, then the next after each swallow', function (): void {
    config()->set('gulp.autoplay', true);

    Native::test(Play::class)
        ->call('onReady', '{}')
        ->assertNativeCalled('Game3d.Commands', fn (array $params): bool => sent($params, ['cmd' => 'timer', 'id' => Play::Pilot, 'repeat' => 0]))
        ->assertSet('target', 'cone-0')
        ->call('onCollision', fell('cone-0'))
        ->assertSet('target', 'cone-1');
});

it('gives up on a target it has not swallowed in two seconds and picks another', function (): void {
    config()->set('gulp.autoplay', true);

    Native::test(Play::class)
        ->call('onReady', '{}')
        ->call('onTimer', (string) json_encode(['id' => Play::Pilot, 'count' => 1]))
        ->assertSet('target', 'cone-1')
        ->assertSet('skipped', ['cone-0' => true]);
});

it('stays under the player\'s finger when autoplay is off', function (): void {
    Native::test(Play::class)->call('onReady', '{}')->assertSet('target', null);
});

it('plays an open level in Levels mode, in a world of its own loaded under night, with its goal on the HUD', function (): void {
    $screen = Native::test(Play::class, data: ['level' => 'cone-corner'])
        ->assertSet('mode', 'levels')
        ->assertSet('level', 'cone-corner')
        ->assertSet('left', 30)
        ->assertSee('1:00')
        ->assertSee('Grow to size 2')
        ->assertSee('SIZE 1 / 2')
        ->assertDontSee('30 LEFT')
        ->assertDontSee('PAUSED');
    $round = $screen->instance();
    assert($round instanceof Play);
    $world = collect($round->world()->toArray());

    expect(Scene::hash($round->world()->toArray()))->toBe(Scene::hash(resolve(Worlds::class)->world('cone-corner')->toArray()))
        ->and($round->world()->toArray())->not->toBe(resolve(HomeScene::class)->build()->toArray())
        ->and($world->where('cmd', 'fade')->last())->toMatchArray(['color' => '#0b0e26', 'over' => 0.0]);

    $screen->call('onReady', '{}')
        ->assertNativeCalled('Game3d.Commands', fn (array $params): bool => sent($params, ['cmd' => 'camera.orbit', 'target' => HoleRig::Hole, 'transition' => 1.2]))
        ->call('pause')
        ->assertSee('PAUSED')
        ->assertSee('LEVELS');
});

it('plays a level still locked as a quick round on the city instead', function (): void {
    Native::test(Play::class, data: ['level' => 'hydrant-lanes'])
        ->assertSet('mode', 'timed')
        ->assertSet('level', 'sunset-square')
        ->assertDontSee('Grow to size 3');
});

it('never plays a test block as a level, even with every level cleared', function (string $lab): void {
    foreach (resolve(Campaign::class)->levels as $id) {
        resolve(ProfileRepository::class)->recordStars($id, 3);
    }

    Native::test(Play::class, data: ['level' => $lab])
        ->assertSet('mode', 'timed')
        ->assertSet('level', 'sunset-square');
})->with(['lab-falls', 'lab-life']);

it('fails a level when the clock runs out short of its size: no stars, and nothing opens', function (): void {
    Native::test(Play::class, data: ['level' => 'cone-corner'])
        ->call('onCollision', fell('cone-0'))
        ->call('onTimer', tick(59))
        ->assertSet('over', false)
        ->call('onTimer', tick(60))
        ->assertSet('over', true)
        ->assertSet('cleared', false)
        ->assertSee('OUT OF TIME')
        ->assertSet('summary.stars', 0)
        ->assertSet('summary.opened', false)
        ->assertSet('summary.percent', 3);

    expect(resolve(ProfileRepository::class)->load()->fresh()?->level_stars)->toBe(['cone-corner' => 0]);
});

it('clears a level the moment the hole reaches its size, starred by the time left, and opens the next level', function (): void {
    $screen = Native::test(Play::class, data: ['level' => 'cone-corner'])
        ->call('onTimer', tick(20));
    foreach (range(0, 11) as $cone) {
        $screen->call('onCollision', fell('cone-'.$cone));
    }
    foreach (range(0, 2) as $bollard) {
        $screen->call('onCollision', fell('bollard-'.$bollard));
    }
    $screen->assertSet('over', false)
        ->assertSee('SIZE 1 / 2')
        ->call('onCollision', fell('bollard-3'))
        ->assertSet('tier', 2)
        ->assertSet('over', true)
        ->assertSet('cleared', true)
        ->assertSee('CLEAR!')
        ->assertSet('summary.stars', 3)
        ->assertSet('summary.percent', 47)
        ->assertSet('summary.opened', true)
        ->assertSet('summary.coins', 219)
        ->assertSet('summary.xp', 970);

    expect(resolve(ProfileRepository::class)->load()->fresh()?->level_stars)->toBe(['cone-corner' => 3])
        ->and(resolve(Campaign::class)->unlocked('park-ring', ['cone-corner' => 3]))->toBeTrue();
});

it('gives fewer stars for less time to spare', function (int $elapsed, int $stars): void {
    resolve(ProfileRepository::class)->recordStars('cone-corner', 1);
    $screen = Native::test(Play::class, data: ['level' => 'park-ring'])
        ->call('onTimer', tick($elapsed));
    foreach (range(0, 11) as $person) {
        $screen->call('onCollision', fell('person-'.$person));
    }
    $screen->assertSet('tier', 2)
        ->assertSet('over', true)
        ->assertSet('summary.stars', $stars)
        ->assertSet('summary.opened', true);
})->with([
    'with 35 seconds left' => [15, 3],
    'with 25 seconds left' => [25, 2],
    'with 24 seconds left' => [26, 1],
]);

it('restarts a level in place, the same level again', function (): void {
    $screen = Native::test(Play::class, data: ['level' => 'cone-corner'])
        ->call('onReady', '{}')
        ->call('pause')
        ->call('restart')
        ->call('onFade', (string) json_encode(['to' => 1]))
        ->assertNativeCalled('Game3d.Commands', fn (array $params): bool => sent($params, ['cmd' => 'scene.reset']))
        ->assertReplacedWith('/play');

    expect($screen->navigationIntent()?->data)->toBe(['level' => 'cone-corner']);
});
