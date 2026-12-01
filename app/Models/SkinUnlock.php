<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\SkinUnlockFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A hole skin the player owns. A skin is unlocked once and never lost, so
 * the row has only the moment it was unlocked.
 *
 * @property int $id
 * @property int $profile_id
 * @property string $skin_id one of config/gulp.php `skins`
 * @property Carbon $unlocked_at
 */
#[Fillable(['skin_id', 'unlocked_at'])]
#[UseFactory(SkinUnlockFactory::class)]
#[WithoutTimestamps]
final class SkinUnlock extends Model
{
    /** @use HasFactory<SkinUnlockFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'unlocked_at' => 'datetime',
        ];
    }
}
