<?php

declare(strict_types=1);

use App\Game\Settings;
use App\Services\Feedback;
use App\Services\FeedbackOutput;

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

/**
 * @param  Closure(): float  $clock
 */
function feedback(RecordedFeedback $output, Settings $settings, Closure $clock): Feedback
{
    return new Feedback($output, fn (): Settings => $settings, $clock, [
        'tap' => ['file' => 'sfx/tap.ogg', 'volume' => 0.7],
        'confirm' => ['file' => 'sfx/confirm.ogg', 'volume' => 0.8],
        'unlock' => ['file' => 'sfx/unlock.ogg', 'volume' => 0.9],
    ], 0.15);
}

it('plays each cue its own sound and buzzes', function (): void {
    $output = new RecordedFeedback;
    $now = 0.0;
    $feedback = feedback($output, new Settings, function () use (&$now): float {
        return $now += 1.0;
    });

    $feedback->tap();
    $feedback->confirm();
    $feedback->unlock();

    expect($output->calls)->toBe([
        'play sfx/tap.ogg 0.7', 'buzz',
        'play sfx/confirm.ogg 0.8', 'buzz',
        'play sfx/unlock.ogg 0.9', 'buzz',
    ]);
});

it('stays silent with sound off, and still at rest with haptics off', function (): void {
    $silent = new RecordedFeedback;
    feedback($silent, new Settings(sound: false), fn (): float => 1.0)->tap();
    $still = new RecordedFeedback;
    feedback($still, new Settings(haptics: false), fn (): float => 1.0)->tap();
    $neither = new RecordedFeedback;
    feedback($neither, new Settings(sound: false, haptics: false), fn (): float => 1.0)->confirm();

    expect($silent->calls)->toBe(['buzz'])
        ->and($still->calls)->toBe(['play sfx/tap.ogg 0.7'])
        ->and($neither->calls)->toBe([]);
});

it('keeps buzzes at least 150 ms apart, but never drops a sound', function (): void {
    $output = new RecordedFeedback;
    $times = [10.0, 10.05, 10.149, 10.15, 10.2, 10.31];
    $feedback = feedback($output, new Settings, function () use (&$times): float {
        return (float) array_shift($times);
    });

    foreach (range(1, 6) as $tap) {
        $feedback->tap();
    }

    expect(array_count_values($output->calls))->toBe(['play sfx/tap.ogg 0.7' => 6, 'buzz' => 3]);
});
