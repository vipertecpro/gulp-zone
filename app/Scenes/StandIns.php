<?php

declare(strict_types=1);

namespace App\Scenes;

use App\Game\Level;
use App\Game\Placement;
use App\Game\PropKind;
use Vipertecpro\Game3d\Scene;

/**
 * Stand-in shapes for every kind of thing, made in memory from primitives
 * in the game's palette. Real models replace them kind by kind
 * (milestone 2).
 */
final class StandIns
{
    private const string Shade = '#2b2f52';

    private const string Foliage = '#7f9f6b';

    private const string Cream = '#f3ecdf';

    private const string Teal = '#2f8f8a';

    private const string Roof = '#8a4b3a';

    private const string Glass = '#ffe3b0';

    public static function look(PropKind $kind): Look
    {
        return match ($kind) {
            PropKind::Bollard => new Look(Shape::cylinder(0.09, 0.8, '#8c8496')),
            PropKind::Cone => new Look(Shape::cylinder(0.12, 0.45, '#ff8a3d'), ['band' => Shape::cylinder(0.125, 0.08, self::Cream, [0.0, 0.05, 0.0])]),
            PropKind::Hydrant => new Look(Shape::cylinder(0.11, 0.7, '#c0392b'), ['cap' => Shape::sphere(0.12, '#c0392b', [0.0, 0.35, 0.0])]),
            PropKind::Person => new Look(
                Shape::capsule(0.16, 1.1, '#6a5cff'),
                ['head' => Shape::sphere(0.12, '#f1c9a5', [0.0, 0.66, 0.0])],
                ['#6a5cff', '#f26a3d', self::Teal, '#ffb347', '#c4553a', '#3d6fd9'],
            ),
            PropKind::Bin => new Look(Shape::cylinder(0.17, 0.9, self::Teal)),
            PropKind::Mailbox => new Look(Shape::box([0.45, 1.1, 0.4], '#d9734e')),
            PropKind::Planter => new Look(Shape::box([0.7, 0.45, 0.7], '#a5673f'), ['bush' => Shape::sphere(0.33, self::Foliage, [0.0, 0.38, 0.0])]),
            PropKind::Lamp => new Look(
                Shape::cylinder(0.07, 4.2, '#3d3550'),
                ['head' => Shape::sphere(0.22, self::Glass, [0.0, 2.15, 0.0])],
                body: [Shape::cylinder(0.12, 4.2, '#3d3550'), Shape::sphere(0.22, self::Glass, [0.0, 2.15, 0.0])],
            ),
            PropKind::Scooter => new Look(Shape::box([0.35, 0.9, 1.2], self::Teal)),
            PropKind::Bench => new Look(Shape::box([1.6, 0.45, 0.5], '#9a6a4a'), ['back' => Shape::box([1.6, 0.5, 0.08], '#9a6a4a', [0.0, 0.45, -0.21])]),
            PropKind::Tree => new Look(
                Shape::cylinder(0.18, 2.2, '#7a5235'),
                ['canopy' => Shape::sphere(1.25, self::Foliage, [0.0, 2.1, 0.0])],
                body: [Shape::cylinder(0.25, 2.2, '#7a5235'), Shape::sphere(1.1, self::Foliage, [0.0, 2.1, 0.0])],
            ),
            PropKind::FoodCart => new Look(Shape::box([2.0, 1.1, 1.2], '#ffb347'), ['parasol' => Shape::cylinder(0.95, 0.08, '#f26a3d', [0.0, 1.05, 0.0])]),
            PropKind::BusShelter => new Look(
                Shape::box([3.0, 2.2, 0.12], self::Teal),
                ['roof' => Shape::box([3.2, 0.15, 1.5], self::Cream, [0.0, 1.15, 0.6])],
                body: [Shape::box([3.0, 2.2, 0.12], self::Teal), Shape::box([3.2, 0.15, 1.5], self::Cream, [0.0, 1.15, 0.6])],
            ),
            PropKind::Car => new Look(
                Shape::box([1.9, 1.0, 4.2], '#d9734e'),
                ['cabin' => Shape::box([1.7, 0.75, 2.2], self::Shade, [0.0, 0.85, -0.2])],
                ['#d9734e', self::Teal, self::Cream, '#6a5cff', '#ffb347', '#c0392b'],
                [Shape::box([1.9, 1.0, 4.2], '#d9734e'), Shape::box([1.7, 0.75, 2.2], self::Shade, [0.0, 0.85, -0.2])],
            ),
            PropKind::Fountain => new Look(
                Shape::cylinder(2.5, 0.6, '#e8e4dc'),
                [
                    'column' => Shape::cylinder(0.35, 1.8, '#e8e4dc', [0.0, 0.9, 0.0]),
                    'water' => Shape::cylinder(2.2, 0.05, '#7ec8e3', [0.0, 0.28, 0.0]),
                ],
                body: [Shape::cylinder(2.5, 0.6, '#e8e4dc'), Shape::cylinder(0.35, 1.8, '#e8e4dc', [0.0, 0.9, 0.0])],
            ),
            PropKind::Van => new Look(Shape::box([2.1, 2.2, 5.2], self::Cream), ['windows' => Shape::box([2.12, 0.5, 3.0], self::Shade, [0.0, 0.45, 0.8])]),
            PropKind::Shop => new Look(
                Shape::box([9.0, 7.5, 9.0], '#d9734e'),
                [
                    'roof' => Shape::box([9.4, 0.6, 9.4], self::Roof, [0.0, 4.05, 0.0]),
                    'awning' => Shape::box([7.0, 0.2, 1.6], self::Teal, [0.0, -1.0, 4.8]),
                    'windows' => Shape::box([6.0, 1.6, 0.1], self::Glass, [0.0, -1.9, 4.52]),
                ],
                ['#d9734e', '#e8cfa4', '#9db58a', '#efc4ad'],
            ),
            PropKind::Bus => new Look(Shape::box([2.6, 3.0, 11.0], self::Teal), ['windows' => Shape::box([2.62, 0.8, 9.0], self::Shade, [0.0, 0.5, 0.0])]),
            PropKind::ClockTower => new Look(
                Shape::box([6.0, 18.0, 6.0], '#e8cfa4'),
                [
                    'roof' => Shape::box([6.6, 2.2, 6.6], self::Roof, [0.0, 10.1, 0.0]),
                    'face' => Shape::box([3.0, 3.0, 0.1], self::Cream, [0.0, 6.0, 3.05]),
                ],
            ),
        };
    }

    /** Declare every model the level's things need, each with as many instances as there are things. */
    public static function models(Scene $scene, Level $level): Scene
    {
        foreach (PropKind::cases() as $kind) {
            $count = count($level->placementsOf($kind));
            if ($count === 0) {
                continue;
            }
            $look = self::look($kind);
            self::primitive($scene, $kind->value, $look->main, $count);
            foreach ($look->parts as $name => $part) {
                self::primitive($scene, $kind->value.'-'.$name, $part, $count);
            }
        }

        return $scene;
    }

    /** Stand a thing in the city: its main shape on the ground with its body on `$layer`, and its parts held on it. */
    public static function place(Scene $scene, Placement $placement, int $index, string $layer): Scene
    {
        $look = self::look($placement->kind);
        $height = $look->main->height();
        $scene->entity(
            $placement->id,
            model: $placement->kind->value,
            position: [$placement->x, round($height / 2, 3), $placement->z],
            yaw: $placement->yaw,
            paint: $look->colors === [] ? null : $look->colors[$index % count($look->colors)],
        );
        $body = ['layer' => $layer, 'friction' => 0.6, 'bounce' => 0.05];
        if ($height > 3.0) {
            // Tall things sink slowly rather than drop: more drag once they move.
            $body['damping'] = [0.6, 0.9];
        }
        if ($look->body !== null) {
            $scene->body($placement->id, 'compound', 'dynamic', $body + ['parts' => array_map(fn (Shape $shape): array => $shape->bodyPart(), $look->body)]);
        } else {
            $scene->body($placement->id, options: $body);
        }
        foreach ($look->parts as $name => $part) {
            $id = self::partId($placement->id, $name);
            $scene->entity($id, model: $placement->kind->value.'-'.$name, position: [$placement->x, $height, $placement->z])
                ->attach($id, $placement->id, offset: $part->offset);
        }

        return $scene;
    }

    /** @return list<string> the ids of the parts held on a thing */
    public static function partIds(Placement $placement): array
    {
        return array_map(
            fn (string $name): string => self::partId($placement->id, $name),
            array_keys(self::look($placement->kind)->parts),
        );
    }

    public static function partId(string $thing, string $part): string
    {
        return $thing.'/'.$part;
    }

    private static function primitive(Scene $scene, string $id, Shape $shape, int $instances): void
    {
        $scene->primitive(
            $id,
            $shape->kind,
            size: $shape->size,
            radius: $shape->radius,
            height: $shape->height,
            color: $shape->color,
            instances: $instances,
            roughness: 0.75,
        );
    }
}
