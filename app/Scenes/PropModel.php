<?php

declare(strict_types=1);

namespace App\Scenes;

use Vipertecpro\Game3d\Facades\Game3d;
use Vipertecpro\Game3d\ModelFacts;

/**
 * How one kind of thing looks and stands in the city: its model files (the
 * variants, given out in turn), the box it is scaled to fit, a turn on top
 * of each placement's yaw, the colours its `body` material is painted in
 * turn, and how its body is made.
 *
 * Sizes are never typed by hand: the scale, the box and every body part come
 * from the file's measured facts (`php artisan game3d:facts`), so a model
 * swapped for another keeps its design size and a body that matches it.
 */
final readonly class PropModel
{
    /**
     * @param  non-empty-list<string>  $files  under `resources/game3d/`, one model each
     * @param  array{0: float, 1: float, 2: float}  $fit  width, height and length (metres) the model is scaled to fit, keeping its shape
     * @param  float  $yaw  degrees added to each placement's yaw, for a file that faces another way than +Z
     * @param  list<string>  $paints  `body` colours given out in turn; none: the file's own colours, all copies drawn as one
     * @param  array<string, 'box'|'capsule'|'cylinder'|'sphere'>  $parts  a compound body, one shape per named node: a cylinder or capsule stands on the ground up to its node's top, a sphere or box sits on its node; none: one shape round the whole model
     * @param  bool  $round  it is round from above (a tree's crown, a basin, a person): its outline is a circle, and its one-shape body a cylinder, not a box
     * @param  bool  $lighter  each file has a lighter version (`*-lod.glb`) drawn from `gulp.models.lod_distance`
     * @param  float  $girth  the share of the drawn width its body takes across the ground: slimmer than the model where a
     *                        chunky kit piece (a big-headed person, a cone's wide foot) would otherwise wedge in the shaft
     *                        or fall less easily than the design's shape
     * @param  string|null  $wheels  a vehicle's wheel nodes hold this in their names: game3d's `rig` rolls them
     */
    public function __construct(
        public array $files,
        public array $fit,
        public float $yaw = 0.0,
        public array $paints = [],
        public array $parts = [],
        public bool $round = false,
        public bool $lighter = false,
        public float $girth = 1.0,
        public ?string $wheels = null,
    ) {}

    /** The engine's model id of a variant: its file's name. */
    public function id(int $variant): string
    {
        return basename($this->file($variant), '.glb');
    }

    public function file(int $variant): string
    {
        return $this->files[$variant % count($this->files)];
    }

    /** Which variant the `$index`th thing of this kind shows. */
    public function variant(int $index): int
    {
        return $index % count($this->files);
    }

    /** The colour the `$index`th thing of this kind is painted, or null for the file's own. */
    public function paint(int $index): ?string
    {
        return $this->paints === [] ? null : $this->paints[$index % count($this->paints)];
    }

    /** The lighter version of a variant's file, or null when it has none. */
    public function lighterFile(int $variant): ?string
    {
        return $this->lighter ? substr($this->file($variant), 0, -4).'-lod.glb' : null;
    }

    public function facts(int $variant): ModelFacts
    {
        return Game3d::facts($this->file($variant));
    }

    /** The uniform scale that fits a variant's measured box into `$fit`. */
    public function scale(int $variant): float
    {
        $size = $this->facts($variant)->size();

        return round(min($this->fit[0] / $size[0], $this->fit[1] / $size[1], $this->fit[2] / $size[2]), 4);
    }

    /** How high to place the origin so the scaled model stands on the ground, metres. */
    public function lift(int $variant): float
    {
        return round(-$this->facts($variant)->min[1] * $this->scale($variant), 3);
    }

    /** How high to place the origin so the scaled model lies on its back on the ground (tipped 90° toward its front), metres. */
    public function back(int $variant): float
    {
        return round($this->facts($variant)->max[2] * $this->scale($variant), 3);
    }

    /** How tall a variant stands once scaled, metres. */
    public function height(int $variant): float
    {
        return round($this->facts($variant)->size()[1] * $this->scale($variant), 3);
    }

    /**
     * A variant's body, scaled, each part placed from the entity's origin.
     *
     * @return non-empty-list<Shape>
     */
    public function body(int $variant): array
    {
        $facts = $this->facts($variant);
        $scale = $this->scale($variant);
        if ($this->parts === []) {
            return [$this->round ? $this->cylinder($facts->min, $facts->max, $facts->min[1], $scale, $this->girth) : $this->box($facts->min, $facts->max, $scale, $this->girth)];
        }
        $shapes = [];
        foreach ($this->parts as $node => $shape) {
            $bounds = $facts->nodeBounds($node) ?? ['min' => $facts->min, 'max' => $facts->max];
            $shapes[] = match ($shape) {
                'box' => $this->box($bounds['min'], $bounds['max'], $scale, $this->girth),
                'cylinder' => $this->cylinder($bounds['min'], $bounds['max'], $facts->min[1], $scale, $this->girth),
                'capsule' => $this->capsule($bounds['min'], $bounds['max'], $facts->min[1], $scale, $this->girth),
                'sphere' => $this->sphere($bounds['min'], $bounds['max'], $scale, $this->girth),
            };
        }

        return $shapes;
    }

    /** How far its body reaches from its middle across the ground in any variant, metres: what must fit through a hole. */
    public function footprint(): float
    {
        $reach = 0.0;
        foreach (array_keys($this->files) as $variant) {
            foreach ($this->body($variant) as $shape) {
                $reach = max($reach, $shape->footprint());
            }
        }

        return round($reach, 3);
    }

    /**
     * What it covers on the ground in any variant, scaled, from its origin:
     * its body and its drawn box (a circle when it is round), for laying out
     * a level so nothing stands in anything else.
     *
     * @return list<Shape>
     */
    public function outline(): array
    {
        $shapes = [];
        foreach (array_keys($this->files) as $variant) {
            $facts = $this->facts($variant);
            $scale = $this->scale($variant);
            $box = $this->box($facts->min, $facts->max, $scale);
            $shapes = [...$shapes, ...$this->body($variant), $this->round
                ? Shape::cylinder(max($box->size[0] ?? 0.0, $box->size[2] ?? 0.0) / 2, $box->height(), $box->offset)
                : $box];
        }

        return $shapes;
    }

    /**
     * The box between two corners of the model's space, scaled, about its middle.
     *
     * @param  array{float, float, float}  $min
     * @param  array{float, float, float}  $max
     */
    private function box(array $min, array $max, float $scale, float $girth = 1.0): Shape
    {
        return Shape::box(
            [round(($max[0] - $min[0]) * $scale * $girth, 3), round(($max[1] - $min[1]) * $scale, 3), round(($max[2] - $min[2]) * $scale * $girth, 3)],
            $this->middle($min, $max, $scale),
        );
    }

    /**
     * A post standing on the model's foot (`$ground`) up to the top of a node's box, as wide as the box.
     *
     * @param  array{float, float, float}  $min
     * @param  array{float, float, float}  $max
     */
    private function cylinder(array $min, array $max, float $ground, float $scale, float $girth = 1.0): Shape
    {
        return Shape::cylinder(
            round(max($max[0] - $min[0], $max[2] - $min[2]) / 2 * $scale * $girth, 3),
            round(($max[1] - $ground) * $scale, 3),
            $this->middle([$min[0], $ground, $min[2]], $max, $scale),
        );
    }

    /**
     * A pill standing on the model's foot up to the top of a node's box, as wide as the box (at least two radii tall).
     *
     * @param  array{float, float, float}  $min
     * @param  array{float, float, float}  $max
     */
    private function capsule(array $min, array $max, float $ground, float $scale, float $girth): Shape
    {
        $radius = round(max($max[0] - $min[0], $max[2] - $min[2]) / 2 * $scale * $girth, 3);

        return Shape::capsule(
            $radius,
            max(2 * $radius, round(($max[1] - $ground) * $scale, 3)),
            $this->middle([$min[0], $ground, $min[2]], $max, $scale),
        );
    }

    /**
     * A ball in a node's box, as wide as the box is on average across the ground.
     *
     * @param  array{float, float, float}  $min
     * @param  array{float, float, float}  $max
     */
    private function sphere(array $min, array $max, float $scale, float $girth): Shape
    {
        return Shape::sphere(round((($max[0] - $min[0]) + ($max[2] - $min[2])) / 4 * $scale * $girth, 3), $this->middle($min, $max, $scale));
    }

    /**
     * @param  array{float, float, float}  $min
     * @param  array{float, float, float}  $max
     * @return list<float>
     */
    private function middle(array $min, array $max, float $scale): array
    {
        return [round(($min[0] + $max[0]) / 2 * $scale, 3), round(($min[1] + $max[1]) / 2 * $scale, 3), round(($min[2] + $max[2]) / 2 * $scale, 3)];
    }
}
