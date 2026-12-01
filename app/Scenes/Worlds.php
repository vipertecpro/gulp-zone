<?php

declare(strict_types=1);

namespace App\Scenes;

use App\Game\Autopilot;
use App\Game\Level;
use App\Game\LevelLoader;
use Vipertecpro\Game3d\Scene;

/**
 * Every level's world, by level id, each read and built once a request:
 * the level, its city, its hole and its round's stage, and the world a
 * screen shows for it.
 *
 * The menus' city (config/gulp.php `level`, Sunset Square) is the one
 * world Splash, Home, the level select, Timed, Solo and Levels' last level
 * share (HomeScene), so going from a menu to its round never reloads.
 * Every other level is a district of its own (DistrictScene), loaded under
 * night.
 */
final class Worlds
{
    /** @var array<string, Level> */
    private array $levels = [];

    /** @var array<string, CityScene> */
    private array $cities = [];

    /** @var array<string, HoleRig> */
    private array $rigs = [];

    /** @var array<string, HoleMarks> */
    private array $marks = [];

    /** @var array<string, CityLife> */
    private array $lives = [];

    /**
     * @param  array{window: float, sight: float, ring_glyph: float, ring_out: float, arrow_gap: float, arrow_size: float}  $marksTuning
     * @param  array{mouth_margin: float, lip_share: float, lip_slope: float, rim_friction: float, fall_friction: float, pull_share: float, pull_extra: float, pull_strength: float, pull_down: float, apron_share: float, apron_extra: float, shaft_share: float, shaft_extra: float, wall: float}  $holeTuning
     * @param  array{walkers: array{most: int, low: int}, walk_pace: float, stride_offset: float, turn: array{walk: float, drive: float}, corner: float, carrier_depth: float, fountain: array<string, mixed>}  $lifeTuning
     */
    public function __construct(
        private readonly LevelLoader $loader,
        public readonly string $home,
        private readonly array $holeTuning,
        private readonly array $marksTuning,
        private readonly array $lifeTuning,
    ) {}

    public function isHome(string $level): bool
    {
        return $level === $this->home;
    }

    public function level(string $id): Level
    {
        return $this->levels[$id] ??= $this->loader->load($id);
    }

    public function rig(string $id): HoleRig
    {
        return $this->rigs[$id] ??= new HoleRig($this->level($id)->ladder, $this->holeTuning);
    }

    public function marks(string $id): HoleMarks
    {
        return $this->marks[$id] ??= new HoleMarks($this->rig($id), $this->level($id)->ladder, $this->level($id)->cameraAngle, $this->marksTuning);
    }

    public function life(string $id): CityLife
    {
        return $this->lives[$id] ??= new CityLife($this->level($id), $this->lifeTuning);
    }

    public function city(string $id): CityScene
    {
        return $this->cities[$id] ??= new CityScene($this->level($id), $this->rig($id), $this->marks($id), $this->life($id));
    }

    public function stage(string $id): RoundStage
    {
        return new RoundStage($this->city($id), $this->marks($id));
    }

    public function autopilot(string $id): Autopilot
    {
        return new Autopilot($this->level($id));
    }

    /** The world a screen shows for a level: the menus' city with its orbit, or a district from above, under night. */
    public function world(string $id): Scene
    {
        return $this->isHome($id) ? new HomeScene($this->city($id))->build() : new DistrictScene($this->city($id))->build();
    }
}
