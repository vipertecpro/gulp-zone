<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Profile;
use App\Models\SkinUnlock;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SkinUnlock> */
final class SkinUnlockFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'profile_id' => Profile::factory(),
            'skin_id' => fake()->randomElement(config()->array('gulp.skins')),
            'unlocked_at' => now(),
        ];
    }
}
