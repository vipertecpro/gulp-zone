<?php

declare(strict_types=1);

namespace App\Scenes;

use App\Game\ModeRules;
use App\Game\Tier;
use App\Ui\Motion;
use App\Ui\Theme;
use Vipertecpro\Game3d\Facades\Game3d;
use Vipertecpro\Game3d\Scene;

/**
 * Turns the one world (HomeScene) into a round and back, as batches, so a
 * round never reloads the city:
 *
 * - `begin()`: the orbit stops and the camera flies down behind the hole,
 *   the menu's dimmed edges ease out, and (on landing, in the engine) the
 *   hole's control comes on, the clock starts and GO! pops.
 * - `swallowed()` and `grew()`: the HUD's pops, as Motion bars; growing
 *   also dips the music under the moment (`mix` `duck`).
 * - `end()`: the hole stops, the end banner pops, and a seen-clock timer
 *   says when to show Results.
 * - `nightfall()` and `again()`: night over the world, then the world put
 *   back as it was given (`scene.reset`) under it, for a new round or Home.
 *
 * The clock is a world-clock timer, so `pause` holds it with the rest of
 * the world; it ticks once a second for PHP to show and judge the time.
 */
final readonly class RoundStage
{
    public const string Clock = 'round-clock';

    public const string Start = 'round-start';

    public const string Results = 'round-results';

    /** Motion bars the HUD is bound to. */
    public const string Go = 'round-go';

    public const string GoOut = 'round-go-out';

    public const string End = 'round-end';

    public const string Swallow = 'hud-swallow';

    public const string Combo = 'hud-combo';

    public const string ComboWindow = 'hud-combo-window';

    public const string Grow = 'hud-grow';

    public function __construct(private CityScene $city, private HoleMarks $marks) {}

    /** The round starts: the window opens over the hole, the camera flies down to it, and as it lands the hole wakes, the clock runs and GO! pops. */
    public function begin(Scene $batch, Tier $tier, ModeRules $rules): Scene
    {
        $fly = config()->float('gulp.round.fly');
        $banner = config()->float('gulp.round.banner');
        $landing = Game3d::scene(CityScene::Engine)
            ->control(HoleRig::Hole, CityScene::Stick, $tier->speed, options: $this->city->stick($tier) + ['enabled' => true])
            ->timer(self::Clock, 1.0, repeat: $rules->limit, clock: 'world')
            ->push(Motion::bar(self::Go, $banner, ease: 'outBack'))
            ->push(Motion::bar(self::GoOut, $banner, delay: $banner * 2))
            ->toArray();

        return $this->marks->open($batch, $tier)
            ->orbitCamera(HoleRig::Hole, $this->city->roundCamera($tier) + ['transition' => $fly])
            ->easeLook(over: $fly, vignette: false)
            ->fade(0.0, Theme::Night, over: config()->float('gulp.home.reveal'))
            ->sequence(self::Start, [['at' => $fly, 'commands' => $landing]]);
    }

    /** A thing went down: the score pops, and the combo pops too when its multiplier stepped up; its window starts over. */
    public function swallowed(Scene $batch, bool $comboStepped): Scene
    {
        $pop = config()->float('gulp.round.pop');
        $batch->push(Motion::bar(self::Swallow, $pop * 2, ease: 'out'))
            ->push(Motion::bar(self::ComboWindow, config()->float('gulp.combo.window'), ease: 'linear'));

        return $comboStepped ? $batch->push(Motion::bar(self::Combo, $pop, ease: 'outBack')) : $batch;
    }

    /** The hole grew a size: the size badge pops, and the music dips under it. */
    public function grew(Scene $batch): Scene
    {
        $duck = static fn (string $key): float => config()->float('gulp.music.grow_duck.'.$key);

        return $batch->push(Motion::bar(self::Grow, config()->float('gulp.round.pop') * 2, ease: 'outBack'))
            ->mix(duck: ['db' => $duck('db'), 'attack' => $duck('attack'), 'hold' => $duck('hold'), 'release' => $duck('release')]);
    }

    /** The round is over: the hole stops where it is, the end banner pops, and Results follows after `round.results_after`. */
    public function end(Scene $batch): Scene
    {
        return $batch
            ->control(HoleRig::Hole, CityScene::Stick, options: ['enabled' => false])
            ->stopTimer(self::Clock)
            ->push(Motion::bar(self::End, config()->float('gulp.round.banner'), ease: 'outBack'))
            ->timer(self::Results, config()->float('gulp.round.results_after'), clock: 'seen');
    }

    /** Night falls over the world: a `fade` event says when it is down. */
    public function nightfall(Scene $batch): Scene
    {
        return $batch->fade(1.0, Theme::Night, over: config()->float('gulp.home.leave'));
    }

    /** Under the night: the world running again and put back as it was given (the city whole, the hole at its start, the orbit, the night held). */
    public function again(Scene $batch): Scene
    {
        return $batch->pause(false)->reset();
    }
}
