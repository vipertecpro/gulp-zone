<?php

declare(strict_types=1);

namespace App\Scenes;

/**
 * One primitive shape of a stand-in: what it is, its measures in metres,
 * its colour, and where it sits from the middle of the thing it belongs to.
 */
final readonly class Shape
{
    /**
     * @param  list<float>|null  $size  a box's [x, y, z]
     * @param  list<float>  $offset  [x, y, z] from the main shape's middle
     */
    private function __construct(
        public string $kind,
        public string $color,
        public ?array $size = null,
        public ?float $radius = null,
        public ?float $height = null,
        public array $offset = [0.0, 0.0, 0.0],
    ) {}

    /**
     * @param  list<float>  $size
     * @param  list<float>  $offset
     */
    public static function box(array $size, string $color, array $offset = [0.0, 0.0, 0.0]): self
    {
        return new self('box', $color, size: $size, offset: $offset);
    }

    /** @param  list<float>  $offset */
    public static function cylinder(float $radius, float $height, string $color, array $offset = [0.0, 0.0, 0.0]): self
    {
        return new self('cylinder', $color, radius: $radius, height: $height, offset: $offset);
    }

    /** @param  list<float>  $offset */
    public static function capsule(float $radius, float $height, string $color, array $offset = [0.0, 0.0, 0.0]): self
    {
        return new self('capsule', $color, radius: $radius, height: $height, offset: $offset);
    }

    /** @param  list<float>  $offset */
    public static function sphere(float $radius, string $color, array $offset = [0.0, 0.0, 0.0]): self
    {
        return new self('sphere', $color, radius: $radius, offset: $offset);
    }

    /** How far it reaches from its own middle across the ground, offset included, metres: its footprint radius. */
    public function footprint(): float
    {
        $reach = $this->kind === 'box' ? hypot(($this->size[0] ?? 1.0) / 2, ($this->size[2] ?? 1.0) / 2) : ($this->radius ?? 0.5);

        return $reach + hypot($this->offset[0] ?? 0.0, $this->offset[2] ?? 0.0);
    }

    /** How tall it stands, metres. */
    public function height(): float
    {
        return match ($this->kind) {
            'box' => $this->size[1] ?? 1.0,
            'sphere' => 2 * ($this->radius ?? 0.5),
            default => $this->height ?? 1.0,
        };
    }

    /**
     * The same shape as one part of a compound body.
     *
     * @return array<string, mixed>
     */
    public function bodyPart(): array
    {
        return array_filter([
            'shape' => $this->kind,
            'size' => $this->size,
            'radius' => $this->radius,
            'height' => $this->height,
            'offset' => $this->offset,
        ], fn (mixed $value): bool => $value !== null);
    }
}
