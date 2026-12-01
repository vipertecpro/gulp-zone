<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Services\FeedbackOutput;

/** Feedback output that writes down each sound and buzz instead of making them. */
final class RecordedFeedback implements FeedbackOutput
{
    /** @var list<string> */
    public array $calls = [];

    public function play(string $file, float $volume): void
    {
        $this->calls[] = "play {$file} {$volume}";
    }

    public function vibrate(): void
    {
        $this->calls[] = 'buzz';
    }
}
