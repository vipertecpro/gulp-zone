<?php

declare(strict_types=1);

namespace App\Game;

use InvalidArgumentException;

/**
 * A city to eat: its size, its round, the hole's ladder, everything standing
 * in it and the ground under it, and (a level on Levels mode's path) its goal.
 */
final readonly class Level
{
    /** @var array<string, Placement> */
    private array $byId;

    /**
     * @param  array{0: float, 1: float}  $holeStart  x and z
     * @param  array<string, PropType>  $types  by kind value
     * @param  list<Placement>  $placements
     */
    public function __construct(
        public string $id,
        public string $name,
        public int $seconds,
        public float $width,
        public float $depth,
        public array $holeStart,
        public TierLadder $ladder,
        public float $cameraAngle,
        public float $cameraFov,
        public float $oneStarShare,
        public float $twoStarShare,
        public PropKind $thirdStarKind,
        public array $types,
        public array $placements,
        public Ground $ground = new Ground,
        public ?Goal $goal = null,
        public ?string $tip = null,
    ) {
        $byId = [];
        foreach ($placements as $placement) {
            if (isset($byId[$placement->id])) {
                throw new InvalidArgumentException("Two things share the id {$placement->id}.");
            }
            if (! isset($types[$placement->kind->value])) {
                throw new InvalidArgumentException("{$placement->id} has no {$placement->kind->value} type.");
            }
            $byId[$placement->id] = $placement;
        }
        $this->byId = $byId;
    }

    public function type(PropKind $kind): PropType
    {
        return $this->types[$kind->value] ?? throw new InvalidArgumentException("No {$kind->value} in {$this->id}.");
    }

    public function placement(string $id): ?Placement
    {
        return $this->byId[$id] ?? null;
    }

    /** Every base point the city holds, the base of the star shares. */
    public function totalBasePoints(): int
    {
        return array_sum(array_map(fn (Placement $placement): int => $this->type($placement->kind)->points, $this->placements));
    }

    /** @return list<Placement> */
    public function placementsOf(PropKind $kind): array
    {
        return array_values(array_filter($this->placements, fn (Placement $placement): bool => $placement->kind === $kind));
    }
}
