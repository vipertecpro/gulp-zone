<?php

declare(strict_types=1);

namespace App\Game;

use InvalidArgumentException;
use JsonException;

/**
 * Reads a level file (resources/levels/<id>.json) into a Level, checking it
 * as it goes, so a typo in a file fails the tests instead of a round.
 */
final readonly class LevelLoader
{
    public function __construct(private string $directory, private float $fitRatio) {}

    /** @throws InvalidArgumentException when the file is missing or malformed */
    public function load(string $id): Level
    {
        $path = $this->directory.'/'.$id.'.json';
        if (! is_file($path)) {
            throw new InvalidArgumentException("No level file at {$path}.");
        }
        try {
            $data = json_decode((string) file_get_contents($path), true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidArgumentException("{$path} is not valid JSON: {$exception->getMessage()}", previous: $exception);
        }
        if (! is_array($data)) {
            throw new InvalidArgumentException("{$path} must hold an object.");
        }

        return $this->fromArray($data);
    }

    /** @param  array<mixed>  $data */
    public function fromArray(array $data): Level
    {
        $hole = $this->array($data, 'hole');
        $tiers = [];
        foreach ($this->array($hole, 'tiers') as $tier) {
            $tier = $this->asArray($tier, 'hole.tiers[]');
            $tiers[] = new Tier(
                number: $this->int($tier, 'tier'),
                radius: $this->float($tier, 'radius'),
                growsAt: $this->int($tier, 'grows_at'),
                cameraDistance: $this->float($tier, 'camera'),
                speed: $this->float($tier, 'speed'),
            );
        }
        if ($tiers === []) {
            throw new InvalidArgumentException('hole.tiers must list at least one tier.');
        }
        $ladder = new TierLadder($tiers, $this->fitRatio);

        $types = [];
        $placements = [];
        foreach ($this->array($data, 'props') as $key => $prop) {
            $kind = PropKind::tryFrom((string) $key) ?? throw new InvalidArgumentException("Unknown prop kind '{$key}'.");
            $prop = $this->asArray($prop, "props.{$key}");
            $types[$kind->value] = new PropType($kind, $this->float($prop, 'size'), $this->int($prop, 'points'), $this->int($prop, 'tier'));
            foreach ($this->array($prop, 'at') as $index => $at) {
                $at = $this->asArray($at, "props.{$key}.at[]");
                if (count($at) < 2 || ! is_numeric($at[0] ?? null) || ! is_numeric($at[1] ?? null)) {
                    throw new InvalidArgumentException("props.{$key}.at[{$index}] must be [x, z] or [x, z, yaw].");
                }
                $placements[] = new Placement(
                    id: $kind->value.'-'.$index,
                    kind: $kind,
                    x: (float) $at[0],
                    z: (float) $at[1],
                    yaw: is_numeric($at[2] ?? null) ? (float) $at[2] : 0.0,
                );
            }
        }

        $map = $this->array($data, 'map');
        $start = $this->array($hole, 'start');
        $camera = $this->array($data, 'camera');
        $stars = $this->array($data, 'stars');

        return new Level(
            id: $this->string($data, 'id'),
            name: $this->string($data, 'name'),
            seconds: $this->int($data, 'seconds'),
            width: $this->float($map, 0),
            depth: $this->float($map, 1),
            holeStart: [$this->float($start, 0), $this->float($start, 1)],
            ladder: $ladder,
            cameraAngle: $this->float($camera, 'angle'),
            cameraFov: $this->float($camera, 'fov'),
            oneStarShare: $this->float($stars, 'one'),
            twoStarShare: $this->float($stars, 'two'),
            thirdStarKind: PropKind::ClockTower,
            types: $types,
            placements: $placements,
        );
    }

    /**
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    private function array(array $data, string $key): array
    {
        return $this->asArray($data[$key] ?? null, $key);
    }

    /** @return array<mixed> */
    private function asArray(mixed $value, string $what): array
    {
        return is_array($value) ? $value : throw new InvalidArgumentException("{$what} must be a list or an object.");
    }

    /** @param  array<mixed>  $data */
    private function float(array $data, string|int $key): float
    {
        return is_int($data[$key] ?? null) || is_float($data[$key] ?? null) ? (float) $data[$key] : throw new InvalidArgumentException("{$key} must be a number.");
    }

    /** @param  array<mixed>  $data */
    private function int(array $data, string $key): int
    {
        return is_int($data[$key] ?? null) ? $data[$key] : throw new InvalidArgumentException("{$key} must be a whole number.");
    }

    /** @param  array<mixed>  $data */
    private function string(array $data, string $key): string
    {
        return is_string($data[$key] ?? null) && $data[$key] !== '' ? $data[$key] : throw new InvalidArgumentException("{$key} must be a name.");
    }
}
