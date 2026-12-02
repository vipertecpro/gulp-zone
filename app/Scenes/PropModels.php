<?php

declare(strict_types=1);

namespace App\Scenes;

use App\Game\Level;
use App\Game\Placement;
use App\Game\PropKind;
use Vipertecpro\Game3d\Scene;

/**
 * The model of every kind of thing in the city, in `resources/game3d/city/`:
 * free kit models (Kenney, KayKit; CC0) and our own, recoloured to the
 * game's palette (CREDITS.md). Each is scaled to the design size it is
 * fitted into, so a footprint stays within the hole of its tier.
 */
final class PropModels
{
    /** The colours cars, people and shops are painted in turn: five against three or four variants, so neighbours differ. */
    private const array Cars = ['#d9734e', '#2f8f8a', '#f3ecdf', '#6a5cff', '#ffb347'];

    private const array People = ['#6a5cff', '#f26a3d', '#2f8f8a', '#ffb347', '#3d6fd9'];

    private const array Walls = ['#d9734e', '#e8cfa4', '#9db58a', '#efc4ad'];

    /** The vehicles' wheel nodes hold this in their names (`wheel-front-left`, …), for game3d's `rig`. */
    private const string Wheels = 'wheel';

    /** How much a thing standing in the city grips what it stands on (the hole's sensor gives it its own grip while it falls). */
    public const float Friction = 0.6;

    /** Things standing taller than this, metres, sink slowly rather than drop: more drag once they move. */
    private const float Tall = 3.0;

    public static function of(PropKind $kind): PropModel
    {
        return match ($kind) {
            PropKind::Bollard => new PropModel(['city/bollard.glb'], [0.2, 0.7, 0.2], round: true),
            PropKind::Cone => new PropModel(['city/cone.glb'], [0.36, 0.45, 0.36], round: true, girth: 0.7),
            PropKind::Hydrant => new PropModel(['city/hydrant.glb'], [0.34, 0.56, 0.34], round: true, girth: 0.7),
            PropKind::Person => new PropModel(['city/person-a.glb', 'city/person-b.glb', 'city/person-c.glb', 'city/person-d.glb'], [0.6, 1.0, 0.6], paints: self::People, parts: ['person' => 'capsule'], round: true, girth: 0.55),
            PropKind::Bin => new PropModel(['city/bin.glb'], [0.32, 0.72, 0.32], round: true),
            PropKind::Mailbox => new PropModel(['city/mailbox.glb'], [0.4, 0.8, 0.4], round: true),
            PropKind::Planter => new PropModel(['city/planter.glb'], [0.7, 0.5, 0.6], girth: 0.7),
            PropKind::Lamp => new PropModel(['city/lamp.glb'], [0.6, 4.2, 0.6], parts: ['pole' => 'cylinder', 'head' => 'box'], girth: 0.5),
            PropKind::Scooter => new PropModel(['city/scooter.glb'], [0.3, 0.8, 1.0]),
            PropKind::Bench => new PropModel(['city/bench.glb'], [1.1, 0.6, 0.5]),
            PropKind::Tree => new PropModel(['city/tree-oak.glb', 'city/tree-round.glb'], [2.6, 4.6, 2.6], parts: ['trunk' => 'cylinder', 'canopy' => 'sphere'], round: true, girth: 0.9),
            PropKind::FoodCart => new PropModel(['city/food-cart.glb'], [2.1, 2.5, 1.6]),
            PropKind::BusShelter => new PropModel(['city/bus-shelter.glb'], [2.72, 2.4, 1.35]),
            PropKind::Car => new PropModel(['city/car-sedan.glb', 'city/car-suv.glb', 'city/car-hatchback.glb'], [1.85, 1.7, 3.9], paints: self::Cars, lighter: true, wheels: self::Wheels),
            PropKind::Fountain => new PropModel(['city/fountain.glb'], [5.0, 2.6, 5.0], parts: ['basin' => 'cylinder', 'column' => 'cylinder'], round: true),
            PropKind::Van => new PropModel(['city/van.glb'], [2.0, 2.3, 4.9], paints: ['#f3ecdf', '#2f8f8a', '#ffb347'], lighter: true, wheels: self::Wheels),
            PropKind::Shop => new PropModel(['city/shop-a.glb', 'city/shop-c.glb', 'city/shop-e.glb'], [6.3, 9.0, 6.8], paints: self::Walls),
            PropKind::Bus => new PropModel(['city/bus.glb'], [2.65, 3.3, 10.4], paints: ['#2f8f8a'], wheels: self::Wheels),
            PropKind::ClockTower => new PropModel(['city/clock-tower.glb'], [6.4, 19.3, 6.4]),
        };
    }

    /**
     * The scooters that drive through the level: each carries a rider.
     *
     * @return list<Placement>
     */
    public static function riding(Level $level): array
    {
        return array_values(array_filter($level->movers(), fn (Placement $mover): bool => $mover->kind === PropKind::Scooter));
    }

    /** How far from the camera a kind is drawn, metres (`gulp.models.far`); null: always. */
    public static function far(PropKind $kind): ?float
    {
        $far = config()->array('gulp.models.far')[$kind->value] ?? null;

        return is_int($far) || is_float($far) ? (float) $far : null;
    }

    /**
     * Declare every model the level's things need: each variant with as
     * many instances as things show it, drawn as one when unpainted, with
     * its lighter version from `gulp.models.lod_distance` and its draw
     * distance from `gulp.models.far`. The kinds only
     * the last size swallows (a shop, the bus, the clock tower) are masked
     * by `$window`, the hole's window, so they never hide it.
     */
    public static function models(Scene $scene, Level $level, int $window): Scene
    {
        $last = $level->ladder->last()->number;
        foreach (PropKind::cases() as $kind) {
            // People also ride the scooters that drive (CityLife), after the people in the city.
            $count = count($level->placementsOf($kind)) + ($kind === PropKind::Person ? count(self::riding($level)) : 0);
            if ($count === 0) {
                continue;
            }
            $biggest = ($level->ladder->smallestFitting($level->type($kind)->size)->number ?? $last) >= $last;
            $model = self::of($kind);
            $shown = [];
            foreach (range(0, $count - 1) as $index) {
                $variant = $model->variant($index);
                $shown[$variant] = ($shown[$variant] ?? 0) + 1;
            }
            foreach ($shown as $variant => $instances) {
                $lighter = $model->lighterFile($variant);
                $scene->model(
                    $model->id($variant),
                    $model->file($variant),
                    instances: $instances,
                    rig: $model->wheels === null ? null : ['wheels' => $model->wheels],
                    far: self::far($kind),
                    shared: $model->paints === [],
                    lods: $lighter === null ? null : [['file' => $lighter, 'distance' => config()->float('gulp.models.lod_distance')]],
                    maskedBy: $biggest ? $window : null,
                );
            }
        }

        return $scene;
    }

    /**
     * Stand the `$index`th thing of its kind in the city: its variant, scaled
     * and painted, on the ground with its body on `$layer`. One tipped over
     * (a lamp knocked flat) lies on its side from its foot, resting on its
     * back rather than its base.
     *
     * One that goes round a route (`$moving`) gets a kinematic body that
     * follows it wherever it is moved (CityLife). A vehicle's wheels roll by
     * game3d's `rig` however its carrier moves it (game3d 2.5.1).
     */
    public static function place(Scene $scene, Placement $placement, int $index, string $layer, bool $moving = false): Scene
    {
        $model = self::of($placement->kind);
        $variant = $model->variant($index);
        $scale = $model->scale($variant);
        $yaw = $placement->yaw + $model->yaw;
        $scene->entity(
            $placement->id,
            model: $model->id($variant),
            position: [$placement->x, $placement->tilt === 0.0 ? $model->lift($variant) : $model->back($variant), $placement->z],
            yaw: $placement->tilt === 0.0 ? $yaw : null,
            paint: $model->paint($index),
            scale: $scale === 1.0 ? null : $scale,
            rotation: $placement->tilt === 0.0 ? null : [$placement->tilt, $yaw, 0.0],
        );
        $body = ['layer' => $layer, 'friction' => self::Friction, 'bounce' => 0.05] + ($moving ? ['follow' => true] : []);
        if ($model->height($variant) > self::Tall) {
            $body['damping'] = [0.6, 0.9];
        }

        return $scene->body($placement->id, 'compound', $moving ? 'kinematic' : 'dynamic', $body + [
            'parts' => array_map(fn (Shape $shape): array => $shape->bodyPart(), $model->body($variant)),
        ]);
    }
}
