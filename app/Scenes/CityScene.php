<?php

declare(strict_types=1);

namespace App\Scenes;

use App\Game\Level;
use App\Game\Tier;
use Vipertecpro\Game3d\Facades\Game3d;
use Vipertecpro\Game3d\Scene;

/**
 * A level's city as a game3d scene: the low warm light, the block's ground
 * (its roads, paths, plazas and lawns), every thing to eat (PropModels),
 * its people walking, traffic driving and fountains running (CityLife)
 * and the hole, with no camera. HomeScene adds the menus' orbit to Sunset
 * Square's and is the one world the menus and Timed and Solo show;
 * DistrictScene frames another level's for Levels mode. A round turns
 * either into play with batches (RoundStage, HoleRig::grow), and
 * `roundCamera()` is the camera a round flies down to.
 */
final readonly class CityScene
{
    public const string Engine = 'gulp';

    public const string Stick = 'stick';

    /**
     * The flat pieces laid as boxes, lowest first: colour, height (their top
     * over the sand) and roughness.
     *
     * @var array<string, array{0: string, 1: float, 2: float}>
     */
    private const array Flats = [
        'road' => ['#5b5266', 0.015, 0.9],
        'path' => ['#d6c0ae', 0.024, 0.92],
        'lawn' => ['#9db58a', 0.027, 1.0],
    ];

    /** How far the sand runs on past the map, metres: people and traffic come in and leave over it. */
    private const float Beyond = 30.0;

    /** Plazas lie over all of those; the road dashes over the roads. */
    private const float PlazaHeight = 0.03;

    private const float LineHeight = 0.02;

    /** A zebra crossing's stripes: how thick and how far apart, metres. */
    private const float Stripe = 0.5;

    private const float StripeEvery = 1.0;

    /**
     * What every quality preset leaves out (`gulp.graphics.overrides`).
     *
     * @return array<string, bool|int|float|string>
     */
    public static function qualityOverrides(): array
    {
        /** @var array<string, bool|int|float|string> $overrides */
        $overrides = config()->array('gulp.graphics.overrides');

        return $overrides;
    }

    public function __construct(private Level $level, private HoleRig $rig, private HoleMarks $marks, private CityLife $life) {}

    /**
     * The city, its light and look, every thing to eat and the hole, with no
     * camera. The hole's control is set up but off until a round turns it on.
     * The quality starts at `auto`; a player's own choice goes as a batch
     * once the world is up, so the scene never depends on it.
     *
     * @param  array{midPoint?: float, roundness?: float, feather?: float, color?: string}|false  $vignette  edges dimmed (the menu); false turns off one a menu's scene left, as the look outlasts a scene
     */
    public function city(array|false $vignette = false): Scene
    {
        $tier = $this->level->ladder->first();
        [$x, $z] = $this->level->holeStart;
        $halfWidth = $this->level->width / 2;
        $halfDepth = $this->level->depth / 2;

        $scene = Game3d::scene(self::Engine.'-'.$this->level->id)
            ->environment(
                sky: '#ffc58f',
                fog: ['start' => 45, 'density' => 0.006, 'color' => '#ffd9bd'],
                ambient: 28000,
                sun: ['direction' => [0.55, -0.42, 0.72], 'intensity' => 95000, 'shadows' => true, 'shadowFar' => 80],
            )
            ->look('agx', contrast: 1.06, vibrance: 1.1, whiteBalance: [0.12, 0.0], vignette: $vignette)
            ->quality('auto', self::qualityOverrides())
            ->passThrough(Layers::passThrough(count($this->level->ladder->tiers)));

        $this->ground($scene, $halfWidth, $halfDepth);
        PropModels::models($scene, $this->level, HoleMarks::WindowGroup);
        $counts = [];
        foreach ($this->level->placements as $placement) {
            $type = $this->level->type($placement->kind);
            $fitting = $this->level->ladder->smallestFitting($type->size) ?? $this->level->ladder->last();
            $index = $counts[$placement->kind->value] = ($counts[$placement->kind->value] ?? -1) + 1;
            PropModels::place($scene, $placement, $index, $this->life->layer($placement, $fitting->number), $placement->route !== null);
        }
        $this->life->build($scene);

        $this->rig->build($scene, $tier, $x, $z);
        $this->marks->build($scene, $tier, $x, $z);

        return $scene->control(HoleRig::Hole, self::Stick, $tier->speed, options: $this->stick($tier) + ['enabled' => false]);
    }

    /**
     * The hole's stick at a tier, whole: the engine forgets a control that is
     * turned off (PLUGIN_ROADMAP D-06), so a round turns it on with all of it.
     *
     * @return array{accel: float, radius: float, turn: float, camera: bool, bounds: array{0: array{0: float, 1: float}, 1: array{0: float, 1: float}}}
     */
    public function stick(Tier $tier): array
    {
        return [
            'accel' => config()->float('gulp.hole.stick_accel'),
            'radius' => config()->float('gulp.hole.stick_radius'),
            'turn' => config()->float('gulp.hole.stick_turn'),
            'camera' => true,
            'bounds' => $this->bounds($tier),
        ];
    }

    /**
     * The round's camera at a tier: circling nothing, behind the hole at the
     * level's pitch and field of view, aimed straight at it.
     *
     * @return array{distance: float, height: float, fov: float, angle: int, spin: int, look: int}
     */
    public function roundCamera(Tier $tier): array
    {
        return $this->framing($tier) + ['fov' => $this->level->cameraFov, 'angle' => 0, 'spin' => 0, 'look' => 0];
    }

    /**
     * The camera at a tier: back and up at the level's pitch, `cameraDistance`
     * from the hole. While something covers the hole it tips up and comes in
     * (`gulp.marks.tip`, `closer`), to look down past it.
     *
     * @return array{distance: float, height: float}
     */
    public function framing(Tier $tier, bool $covered = false): array
    {
        $pitch = deg2rad($this->level->cameraAngle + ($covered ? config()->float('gulp.marks.tip') : 0.0));
        $distance = $tier->cameraDistance * ($covered ? config()->float('gulp.marks.closer') : 1.0);

        return [
            'distance' => round($distance * cos($pitch), 2),
            'height' => round($distance * sin($pitch), 2),
        ];
    }

    /** The map's longer side, metres: what a camera framing the whole district has to take in. */
    public function span(): float
    {
        return max($this->level->width, $this->level->depth);
    }

    /**
     * Where the hole's middle may go: the map, less its radius.
     *
     * @return array{0: array{0: float, 1: float}, 1: array{0: float, 1: float}}
     */
    public function bounds(Tier $tier): array
    {
        $x = $this->level->width / 2 - $tier->radius;
        $z = $this->level->depth / 2 - $tier->radius;

        return [[-$x, -$z], [$x, $z]];
    }

    /**
     * The block: sand ground with a body, then the level's roads, paths,
     * plazas, lawns and road dashes, each kind one model sized per piece and
     * all cut where the hole's mouth is. Each kind sits a little higher than
     * the one it may lie on (road, path, lawn, plaza), so none flickers.
     */
    private function ground(Scene $scene, float $halfWidth, float $halfDepth): void
    {
        $cut = HoleRig::Cut;
        $ground = $this->level->ground;
        $scene->primitive('ground', 'box', size: [$halfWidth * 2 + 2 * self::Beyond, 1.0, $halfDepth * 2 + 2 * self::Beyond], color: '#e8cfa4', roughness: 0.95, maskedBy: $cut)
            ->entity('ground', model: 'ground', position: [0, -0.5, 0])
            ->body('ground', motion: 'static', options: ['layer' => Layers::Ground, 'friction' => 0.8]);
        foreach (self::Flats as $kind => [$color, $height, $roughness]) {
            $pieces = ['road' => $ground->roads, 'path' => $ground->paths, 'lawn' => $ground->lawns][$kind];
            if ($pieces === []) {
                continue;
            }
            $scene->primitive($kind, 'box', size: [1.0, $height, 1.0], color: $color, instances: count($pieces), roughness: $roughness, shared: true, maskedBy: $cut);
            foreach ($pieces as $index => [$x, $z, $width, $depth]) {
                $scene->entity("{$kind}-{$index}", model: $kind, position: [$x, $height / 2, $z], scale: [$width, 1.0, $depth]);
            }
        }
        if ($ground->plazas !== []) {
            $scene->primitive('plaza', 'cylinder', radius: 1.0, height: self::PlazaHeight, color: '#efc4ad', instances: count($ground->plazas), roughness: 0.9, segments: 64, shared: true, maskedBy: $cut);
            foreach ($ground->plazas as $index => [$x, $z, $radius]) {
                $scene->entity('plaza-'.$index, model: 'plaza', position: [$x, self::PlazaHeight / 2, $z], scale: [$radius, 1.0, $radius]);
            }
        }
        $this->zebras($scene);
        if ($ground->lines !== []) {
            $scene->primitive('line', 'box', size: [0.18, self::LineHeight, 2.4], color: '#f3ecdf', lit: true, instances: count($ground->lines), shared: true, maskedBy: $cut);
            foreach ($ground->lines as $index => [$x, $z, $yaw]) {
                $scene->entity('line-'.$index, model: 'line', position: [$x, self::LineHeight / 2, $z], yaw: $yaw);
            }
        }
    }

    /**
     * The zebra crossings: white stripes, as thick as `Stripe` and
     * `StripeEvery` apart, each across the crossing's shorter side, all one
     * model.
     */
    private function zebras(Scene $scene): void
    {
        $stripes = [];
        foreach ($this->level->ground->zebras as [$x, $z, $width, $depth]) {
            $along = max($width, $depth);
            $count = max(1, (int) floor(($along - self::Stripe) / self::StripeEvery) + 1);
            $first = -($count - 1) * self::StripeEvery / 2;
            for ($index = 0; $index < $count; $index++) {
                $shift = $first + $index * self::StripeEvery;
                $stripes[] = $width < $depth
                    ? [$x, $z + $shift, $width, self::Stripe]
                    : [$x + $shift, $z, self::Stripe, $depth];
            }
        }
        if ($stripes === []) {
            return;
        }
        $scene->primitive('zebra', 'box', size: [1.0, self::LineHeight, 1.0], color: '#f3ecdf', instances: count($stripes), roughness: 0.9, shared: true, maskedBy: HoleRig::Cut);
        foreach ($stripes as $index => [$x, $z, $width, $depth]) {
            $scene->entity('zebra-'.$index, model: 'zebra', position: [round($x, 3), self::LineHeight / 2, round($z, 3)], scale: [round($width, 3), 1.0, round($depth, 3)]);
        }
    }
}
