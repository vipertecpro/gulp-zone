<?php

declare(strict_types=1);

namespace App\Game;

use InvalidArgumentException;

/**
 * A city to eat: its size, its round, the hole's ladder, everything standing
 * in it and the ground under it, the routes its people and traffic go
 * through, their signals and timing, and (a level on Levels mode's path)
 * its goal.
 */
final readonly class Level
{
    /** @var array<string, Placement> */
    private array $byId;

    /**
     * @param  array{0: float, 1: float}  $holeStart  x and z
     * @param  array<string, PropType>  $types  by kind value
     * @param  list<Placement>  $placements
     * @param  array<string, Route>  $routes  by id
     * @param  Traffic|null  $traffic  every mover's timing (none for a city without routes)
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
        public array $routes = [],
        public Signals $signals = new Signals,
        public ?Traffic $traffic = null,
    ) {
        $byId = [];
        foreach ($placements as $placement) {
            if (isset($byId[$placement->id])) {
                throw new InvalidArgumentException("Two things share the id {$placement->id}.");
            }
            if (! isset($types[$placement->kind->value])) {
                throw new InvalidArgumentException("{$placement->id} has no {$placement->kind->value} type.");
            }
            if ($placement->route !== null && ! isset($routes[$placement->route])) {
                throw new InvalidArgumentException("{$placement->id} goes round a route the level has not got.");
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

    public function route(string $id): Route
    {
        return $this->routes[$id] ?? throw new InvalidArgumentException("No route {$id} in {$this->id}.");
    }

    /** A mover's timing through the city. */
    public function timeline(string $mover): Timeline
    {
        return ($this->traffic ?? throw new InvalidArgumentException("No traffic in {$this->id}."))->timeline($mover);
    }

    /**
     * Everything that goes through on a route: the people walking and the traffic.
     *
     * @return list<Placement>
     */
    public function movers(): array
    {
        return array_values(array_filter($this->placements, fn (Placement $placement): bool => $placement->route !== null));
    }

    /**
     * The people walking, in order: the walkers that animate (`gulp.life.walkers`).
     *
     * @return list<Placement>
     */
    public function walkers(): array
    {
        return array_values(array_filter($this->movers(), fn (Placement $placement): bool => $placement->kind->walks()));
    }

    /** @return list<Placement> */
    public function placementsOf(PropKind $kind): array
    {
        return array_values(array_filter($this->placements, fn (Placement $placement): bool => $placement->kind === $kind));
    }
}
