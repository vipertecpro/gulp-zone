<?php

declare(strict_types=1);

namespace App\Models;

use App\Game\Mode;
use App\Game\Quality;
use App\Game\Settings;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * The player's profile: the one saved row (see ProfileRepository).
 *
 * @property int $id
 * @property int $coins
 * @property int $xp
 * @property list<string> $owned_skins
 * @property string $equipped_skin
 * @property bool $sound
 * @property bool $music
 * @property bool $haptics
 * @property Quality $quality
 * @property Mode $mode
 * @property array<string, int> $level_stars level id => best stars
 */
#[Fillable(['coins', 'xp', 'owned_skins', 'equipped_skin', 'sound', 'music', 'haptics', 'quality', 'mode', 'level_stars'])]
final class Profile extends Model
{
    public function settings(): Settings
    {
        return new Settings($this->sound, $this->music, $this->haptics, $this->quality);
    }

    public function owns(string $skin): bool
    {
        return in_array($skin, $this->owned_skins, true);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'coins' => 'integer',
            'xp' => 'integer',
            'owned_skins' => 'array',
            'sound' => 'boolean',
            'music' => 'boolean',
            'haptics' => 'boolean',
            'quality' => Quality::class,
            'mode' => Mode::class,
            'level_stars' => 'array',
        ];
    }
}
