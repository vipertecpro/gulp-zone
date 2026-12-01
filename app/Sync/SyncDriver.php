<?php

declare(strict_types=1);

namespace App\Sync;

use App\Models\Profile;

/**
 * Where the player's profile goes besides the phone. Gulp Zone is free and
 * offline: the default LocalSyncDriver keeps it in the phone's SQLite
 * database and sends nothing. HttpSyncDriver, shipped commented out (see
 * docs/ONLINE.md), copies it to a server of your own so a player can carry
 * it to another phone.
 *
 * ProfileRepository calls the driver after its own SQLite work, so a driver
 * never decides what the phone shows. Neither call may hold up a frame.
 */
interface SyncDriver
{
    /** The profile was saved and its version went up: send it. */
    public function push(Profile $profile): void;

    /** The profile was opened for this launch: bring in the server's copy if it is newer. */
    public function pull(Profile $profile): void;
}
