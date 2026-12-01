<?php

declare(strict_types=1);

namespace App\Services;

/** Where feedback goes: a sound through the game3d mixer and the phone's buzz. */
interface FeedbackOutput
{
    /** Play a file under the app's game3d assets (`sfx/...ogg`). */
    public function play(string $file, float $volume): void;

    public function vibrate(): void;
}
