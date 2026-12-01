<?php

declare(strict_types=1);

namespace App\Sync;

/*
| SyncProfile: the offline queue for online sync, written in full and
| shipped commented out with HttpSyncDriver (docs/ONLINE.md).
|
| How it works in production:
| - It runs on NativePHP's device queue worker: the `database` connection,
|   which NativePHP sets on the phone, in the same SQLite file and on its
|   own PHP thread. It outlives a closed app and a lost connection.
| - One waits at a time (ShouldBeUniqueUntilProcessing): ten quick saves
|   queue one job, and the job reads the profile as it is when it runs, so
|   the newest copy goes out once.
| - A failed exchange is retried gulp.sync.retries times, waiting
|   gulp.sync.backoff seconds and doubling each time. Should it still fail,
|   nothing is lost: the next save queues a new job with the whole profile.
*/

// use App\Models\Profile;
// use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
// use Illuminate\Contracts\Queue\ShouldQueue;
// use Illuminate\Foundation\Queue\Queueable;
//
// final class SyncProfile implements ShouldBeUniqueUntilProcessing, ShouldQueue
// {
//     use Queueable;
//
//     public function __construct()
//     {
//         $this->onConnection('database');
//     }
//
//     public function tries(): int
//     {
//         return config()->integer('gulp.sync.retries');
//     }
//
//     /** @return list<int> seconds before each retry: the first wait, then double each time */
//     public function backoff(): array
//     {
//         $first = config()->integer('gulp.sync.backoff');
//
//         return array_map(fn (int $retry): int => $first * 2 ** $retry, range(0, max(0, $this->tries() - 2)));
//     }
//
//     /** Read straight from the database: ProfileRepository::load() would queue another pull. */
//     public function handle(HttpSyncDriver $driver): void
//     {
//         $profile = Profile::query()->oldest('id')->first();
//         if ($profile instanceof Profile) {
//             $driver->exchange($profile);
//         }
//     }
// }
