<?php

declare(strict_types=1);

namespace App\Providers;

use App\Sync\LocalSyncDriver;
use App\Sync\SyncDriver;
use App\Sync\SyncDriverUnavailable;
use Illuminate\Support\ServiceProvider;

/**
 * Binds the sync driver config/gulp.php `sync.driver` names (GULP_SYNC_DRIVER).
 * `local` is the default and the only one built in. `http` throws until
 * HttpSyncDriver and the line for it below are uncommented, as
 * docs/ONLINE.md's "Switching it on" says.
 */
final class SyncServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SyncDriver::class, function (): SyncDriver {
            $driver = config()->string('gulp.sync.driver');

            return match ($driver) {
                'local' => new LocalSyncDriver,
                // 'http' => resolve(\App\Sync\HttpSyncDriver::class),
                default => throw SyncDriverUnavailable::named($driver),
            };
        });
    }
}
