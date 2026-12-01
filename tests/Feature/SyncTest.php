<?php

declare(strict_types=1);

use App\Services\ProfileRepository;
use App\Sync\LocalSyncDriver;
use App\Sync\SyncDriver;
use App\Sync\SyncDriverUnavailable;
use Tests\Fakes\RecordedSync;

it('keeps the profile on the phone by default: the local driver', function (): void {
    expect(config('gulp.sync.driver'))->toBe('local')
        ->and(resolve(SyncDriver::class))->toBeInstanceOf(LocalSyncDriver::class);
});

it('stops with a pointer to docs/ONLINE.md when http is asked for before it is switched on', function (): void {
    config()->set('gulp.sync.driver', 'http');

    expect(fn (): SyncDriver => resolve(SyncDriver::class))
        ->toThrow(SyncDriverUnavailable::class, 'docs/ONLINE.md');
});

it('refuses a driver it does not know', function (): void {
    config()->set('gulp.sync.driver', 'carrier-pigeon');

    expect(fn (): SyncDriver => resolve(SyncDriver::class))
        ->toThrow(SyncDriverUnavailable::class, "Unknown sync driver 'carrier-pigeon'");
});

it('asks the driver for a newer copy once per launch and hands it every save', function (): void {
    $sync = new RecordedSync;
    app()->instance(SyncDriver::class, $sync);
    $repository = resolve(ProfileRepository::class);

    $repository->load();
    $repository->load();
    $repository->unlockSkin('monster-mouth');
    $repository->recordStars('sunset-square', 2, 30_000);

    expect($sync->calls)->toBe(['pull v0', 'push v1', 'push v2']);
});
