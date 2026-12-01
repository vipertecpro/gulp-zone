<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Models\Profile;
use App\Sync\SyncDriver;

/** A sync driver that writes down what it was asked to send and fetch. */
final class RecordedSync implements SyncDriver
{
    /** @var list<string> */
    public array $calls = [];

    public function push(Profile $profile): void
    {
        $this->calls[] = "push v{$profile->version}";
    }

    public function pull(Profile $profile): void
    {
        $this->calls[] = "pull v{$profile->version}";
    }
}
