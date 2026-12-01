<?php

declare(strict_types=1);

namespace App\Models;

use App\Game\Mode;
use App\Game\Quality;
use App\Game\Settings;
use Database\Factories\ProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The player's profile: the one saved row (see ProfileRepository). The best
 * result on each level and the skins unlocked live in tables of their own
 * and read back here as `level_stars` and `owned_skins`.
 *
 * @property int $id
 * @property int $coins
 * @property int $xp
 * @property string $equipped_skin
 * @property Mode $mode
 * @property bool $sound
 * @property bool $music
 * @property bool $haptics
 * @property Quality $quality
 * @property int $version goes up with every save; online sync compares it (docs/ONLINE.md)
 * @property-read list<string> $owned_skins skin ids, in the order they were unlocked
 * @property-read array<string, int> $level_stars level id => best stars in Levels, by level id
 */
#[Fillable(['coins', 'xp', 'equipped_skin', 'mode', 'sound', 'music', 'haptics', 'quality', 'version'])]
#[UseFactory(ProfileFactory::class)]
final class Profile extends Model
{
    /** @use HasFactory<ProfileFactory> */
    use HasFactory;

    /** @return HasMany<LevelResult, $this> */
    public function levelResults(): HasMany
    {
        return $this->hasMany(LevelResult::class);
    }

    /** @return HasMany<SkinUnlock, $this> */
    public function skinUnlocks(): HasMany
    {
        return $this->hasMany(SkinUnlock::class);
    }

    public function settings(): Settings
    {
        return new Settings($this->sound, $this->music, $this->haptics, $this->quality);
    }

    public function owns(string $skin): bool
    {
        return in_array($skin, $this->owned_skins, true);
    }

    /** @return Attribute<list<string>, never> */
    protected function ownedSkins(): Attribute
    {
        return Attribute::get(fn (): array => array_values($this->skinUnlocks->sortBy('id')->map(fn (SkinUnlock $unlock): string => $unlock->skin_id)->all()));
    }

    /** @return Attribute<array<string, int>, never> */
    protected function levelStars(): Attribute
    {
        return Attribute::get(fn (): array => $this->levelResults
            ->where('mode', Mode::Levels)
            ->sortBy('level_id')
            ->mapWithKeys(fn (LevelResult $result): array => [$result->level_id => $result->best_stars])
            ->all());
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'coins' => 'integer',
            'xp' => 'integer',
            'mode' => Mode::class,
            'sound' => 'boolean',
            'music' => 'boolean',
            'haptics' => 'boolean',
            'quality' => Quality::class,
            'version' => 'integer',
        ];
    }
}
