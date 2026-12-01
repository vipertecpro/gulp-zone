<?php

declare(strict_types=1);

namespace App\Sync;

use App\Models\Profile;

/**
 * The default, and the only driver built in: the profile lives in the
 * phone's SQLite database (`profiles`, `level_results` and `skin_unlocks`)
 * and nowhere else, so there is nothing to send and nothing to fetch.
 */
final readonly class LocalSyncDriver implements SyncDriver
{
    public function push(Profile $profile): void
    {
        // The SQLite row is the only copy: ProfileRepository has already saved it.
    }

    public function pull(Profile $profile): void
    {
        // No other copy exists to be newer.
    }
}
