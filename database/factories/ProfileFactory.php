<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Game\Mode;
use App\Game\Quality;
use App\Models\Profile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A new player's profile, as ProfileRepository makes one: no coins or XP,
 * the starting skin worn, every switch on.
 *
 * @extends Factory<Profile>
 */
final class ProfileFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'coins' => 0,
            'xp' => 0,
            'equipped_skin' => config()->string('gulp.profile.skin'),
            'mode' => Mode::Timed,
            'sound' => true,
            'music' => true,
            'haptics' => true,
            'quality' => Quality::Auto,
            'version' => 0,
        ];
    }
}
