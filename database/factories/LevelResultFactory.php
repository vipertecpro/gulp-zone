<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Game\Mode;
use App\Models\LevelResult;
use App\Models\Profile;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<LevelResult> */
final class LevelResultFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'profile_id' => Profile::factory(),
            'mode' => Mode::Levels,
            'level_id' => fake()->unique()->slug(2),
            'best_stars' => fake()->numberBetween(0, 3),
            'best_score' => fake()->numberBetween(0, 150_000),
        ];
    }
}
