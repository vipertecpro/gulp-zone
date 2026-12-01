<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\LevelResultFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * The player's best on one level: the most stars and the highest score,
 * each kept on its own (a later round can beat one and not the other).
 *
 * @property int $id
 * @property int $profile_id
 * @property string $level_id the level file's id, as in resources/levels/<id>.json
 * @property int $best_stars 0 to 3
 * @property int $best_score
 */
#[Fillable(['level_id', 'best_stars', 'best_score'])]
#[UseFactory(LevelResultFactory::class)]
final class LevelResult extends Model
{
    /** @use HasFactory<LevelResultFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'best_stars' => 'integer',
            'best_score' => 'integer',
        ];
    }
}
