<?php

declare(strict_types=1);

namespace App\Services;

use Native\Mobile\Facades\Device;
use Vipertecpro\Game3d\Facades\Game3d;

/** Feedback on the phone: game3d's interface sound (its one mixer) and Device::vibrate(). Off the phone both do nothing. */
final class DeviceFeedback implements FeedbackOutput
{
    public function play(string $file, float $volume): void
    {
        Game3d::sound($file, $volume);
    }

    public function vibrate(): void
    {
        Device::vibrate();
    }
}
