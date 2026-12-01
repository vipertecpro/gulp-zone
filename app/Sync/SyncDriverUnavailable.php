<?php

declare(strict_types=1);

namespace App\Sync;

use LogicException;

/** GULP_SYNC_DRIVER names a driver this build does not have. */
final class SyncDriverUnavailable extends LogicException
{
    public static function named(string $driver): self
    {
        return new self(match ($driver) {
            'http' => 'GULP_SYNC_DRIVER=http needs App\Sync\HttpSyncDriver, which ships commented out. '
                .'Follow docs/ONLINE.md to switch online sync on, or set GULP_SYNC_DRIVER=local.',
            default => "Unknown sync driver '{$driver}' in GULP_SYNC_DRIVER: use local, "
                .'or http once docs/ONLINE.md has switched it on.',
        });
    }
}
