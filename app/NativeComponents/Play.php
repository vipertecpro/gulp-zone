<?php

declare(strict_types=1);

namespace App\NativeComponents;

use App\Game\Combo;
use App\Game\Level;
use App\Game\Placement;
use App\Game\Round;
use App\Scenes\HoleRig;
use App\Scenes\StandIns;
use App\Scenes\SunsetSquareScene;
use Illuminate\View\View;
use Native\Mobile\Edge\NativeComponent;
use Vipertecpro\Game3d\Facades\Game3d;
use Vipertecpro\Game3d\Scene;

/**
 * A round of Gulp Zone: the city, the hole under the player's finger, and
 * the score. The engine does the falling; this screen hears each thing
 * that reaches the bottom of the shaft (a `collision` with the bottom
 * sensor), scores it, and grows the hole when its points say so.
 */
final class Play extends NativeComponent
{
    public const string Clock = 'round-clock';

    public int $basePoints = 0;

    public int $score = 0;

    public int $multiplier = 1;

    public ?float $lastSwallowAt = null;

    /** @var array<string, int> by kind value */
    public array $eaten = [];

    public int $tier = 1;

    public int $secondsLeft = 0;

    public float $startedAt = 0.0;

    public bool $over = false;

    public function mount(): void
    {
        $this->secondsLeft = $this->level()->seconds;
        $this->startedAt = microtime(true);
    }

    public function world(): Scene
    {
        return resolve(SunsetSquareScene::class)->build()
            ->timer(self::Clock, 1.0, repeat: $this->level()->seconds, clock: 'seen');
    }

    /** A thing reached the bottom of the shaft: score it, take its held parts away, and grow if it is time. */
    public function onCollision(string $payload): void
    {
        $data = json_decode($payload, true);
        $pair = is_array($data) ? [$data['a'] ?? null, $data['b'] ?? null] : [];
        if (! in_array(HoleRig::Bottom, $pair, true)) {
            return;
        }
        $id = $pair[0] === HoleRig::Bottom ? $pair[1] : $pair[0];
        $placement = is_string($id) ? $this->level()->placement($id) : null;
        if (! $placement instanceof Placement || ($this->eaten['@'.$placement->id] ?? 0) > 0) {
            return;
        }

        $swallowed = $this->round()->swallow($this->level()->type($placement->kind), microtime(true) - $this->startedAt);
        $this->basePoints = $swallowed->round->basePoints;
        $this->score = $swallowed->round->score;
        $this->multiplier = $swallowed->multiplier;
        $this->lastSwallowAt = $swallowed->round->combo->lastAt;
        $this->eaten = $swallowed->round->eaten + ['@'.$placement->id => 1];

        $batch = Game3d::scene(SunsetSquareScene::Engine);
        foreach (StandIns::partIds($placement) as $part) {
            $batch->removeEntity($part);
        }
        $reached = $this->level()->ladder->at($this->basePoints);
        if ($reached->number > $this->tier) {
            $this->tier = $reached->number;
            $scene = resolve(SunsetSquareScene::class);
            $seconds = config()->float('gulpzone.hole.grow_seconds');
            resolve(HoleRig::class)->grow($batch, $reached, $seconds)
                ->tween('camera-grow', $scene->framing($reached), duration: $seconds, ease: 'out', report: false)
                ->control(HoleRig::Hole, SunsetSquareScene::Stick, $reached->speed, options: ['bounds' => $scene->bounds($reached)]);
        }
        $batch->send();
    }

    /** The round's clock: one tick a second of real time; at zero the hole stops. */
    public function onTimer(string $payload): void
    {
        $data = json_decode($payload, true);
        if (! is_array($data) || ($data['id'] ?? null) !== self::Clock) {
            return;
        }
        $count = is_int($data['count'] ?? null) ? $data['count'] : 0;
        $this->secondsLeft = max(0, $this->level()->seconds - $count);
        if ($this->secondsLeft === 0 && ! $this->over) {
            $this->over = true;
            Game3d::scene(SunsetSquareScene::Engine)->control(HoleRig::Hole, SunsetSquareScene::Stick, options: ['enabled' => false])->send();
        }
    }

    public function progress(): float
    {
        return $this->level()->ladder->progress($this->basePoints);
    }

    public function render(): View
    {
        return view('native.play');
    }

    private function round(): Round
    {
        $eaten = array_filter($this->eaten, fn (string $key): bool => ! str_starts_with($key, '@'), ARRAY_FILTER_USE_KEY);
        $combo = new Combo(config()->float('gulpzone.combo.window'), config()->integer('gulpzone.combo.cap'), $this->multiplier, $this->lastSwallowAt);

        return new Round($combo, $this->basePoints, $this->score, $eaten);
    }

    private function level(): Level
    {
        return resolve(Level::class);
    }
}
