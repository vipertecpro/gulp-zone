<?php

declare(strict_types=1);

namespace App\Scenes;

use App\Game\Level;
use App\Game\Tier;
use Vipertecpro\Game3d\Facades\Game3d;
use Vipertecpro\Game3d\Scene;

/**
 * Sunset Square as a game3d scene: the low warm light, the block's ground,
 * roads and plaza, every thing to eat (as stand-ins until the real models
 * land) and the hole, with no camera. HomeScene adds the menus' orbit and
 * is the one world every screen shows; a round turns it into play with
 * batches (RoundStage, HoleRig::grow), and `roundCamera()` is the camera a
 * round flies down to.
 */
final readonly class SunsetSquareScene
{
    public const string Engine = 'gulp';

    public const string Stick = 'stick';

    public function __construct(private Level $level, private HoleRig $rig) {}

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
            ->quality('auto')
            ->passThrough(Layers::passThrough(count($this->level->ladder->tiers)));

        $this->ground($scene, $halfWidth, $halfDepth);
        StandIns::models($scene, $this->level);
        $counts = [];
        foreach ($this->level->placements as $placement) {
            $type = $this->level->type($placement->kind);
            $fitting = $this->level->ladder->smallestFitting($type->size) ?? $this->level->ladder->last();
            $index = $counts[$placement->kind->value] = ($counts[$placement->kind->value] ?? -1) + 1;
            StandIns::place($scene, $placement, $index, Layers::fits($fitting->number));
        }

        $this->rig->build($scene, $tier, $x, $z);

        return $scene
            ->control(HoleRig::Hole, self::Stick, $tier->speed, options: [
                'accel' => config()->float('gulp.hole.stick_accel'),
                'radius' => config()->float('gulp.hole.stick_radius'),
                'turn' => 0,
                'camera' => true,
                'bounds' => $this->bounds($tier),
                'enabled' => false,
            ]);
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
     * The camera at a tier: back and up at the level's pitch, `cameraDistance` from the hole.
     *
     * @return array{distance: float, height: float}
     */
    public function framing(Tier $tier): array
    {
        $pitch = deg2rad($this->level->cameraAngle);

        return [
            'distance' => round($tier->cameraDistance * cos($pitch), 2),
            'height' => round($tier->cameraDistance * sin($pitch), 2),
        ];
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

    /** The block: sand ground with a body, two crossing roads, the round plaza and its paving ring, all cut where the hole's mouth is. */
    private function ground(Scene $scene, float $halfWidth, float $halfDepth): void
    {
        $roadWidth = 10.0;
        $cut = HoleRig::Cut;
        $scene->primitive('ground', 'box', size: [$halfWidth * 2 + 20, 1.0, $halfDepth * 2 + 20], color: '#e8cfa4', roughness: 0.95, maskedBy: $cut)
            ->primitive('road-ns', 'box', size: [$roadWidth, 0.02, $halfDepth * 2], color: '#5b5266', roughness: 0.9, maskedBy: $cut)
            ->primitive('road-ew', 'box', size: [$halfWidth * 2, 0.02, $roadWidth], color: '#5b5266', roughness: 0.9, maskedBy: $cut)
            ->primitive('line', 'box', size: [0.18, 0.025, 2.4], color: '#f3ecdf', lit: true, instances: 20, maskedBy: $cut)
            ->primitive('plaza', 'cylinder', radius: 9.0, height: 0.03, color: '#efc4ad', roughness: 0.9, segments: 64, maskedBy: $cut)
            ->primitive('lawn', 'box', size: [9.0, 0.03, 9.0], color: '#9db58a', instances: 4, roughness: 1.0, maskedBy: $cut)
            ->entity('ground', model: 'ground', position: [0, -0.5, 0])
            ->body('ground', motion: 'static', options: ['layer' => Layers::Ground, 'friction' => 0.8])
            ->entity('road-ns', model: 'road-ns', position: [0, 0.005, 0])
            ->entity('road-ew', model: 'road-ew', position: [0, 0.005, 0])
            ->entity('plaza', model: 'plaza', position: [0, 0.015, 0]);
        foreach ([[1, 1], [-1, 1], [1, -1], [-1, -1]] as $index => [$sx, $sz]) {
            $scene->entity('lawn-'.$index, model: 'lawn', position: [$sx * 13.5, 0.015, $sz * 13.5]);
        }
        $line = 0;
        foreach ([-24, -19, -14, 14, 19, 24] as $along) {
            $scene->entity('line-'.$line++, model: 'line', position: [0, 0.0125, $along]);
            $scene->entity('line-'.$line++, model: 'line', position: [$along, 0.0125, 0], yaw: 90);
        }
    }
}
