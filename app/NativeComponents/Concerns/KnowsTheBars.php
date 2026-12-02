<?php

declare(strict_types=1);

namespace App\NativeComponents\Concerns;

use Native\Mobile\Attributes\On;
use Vipertecpro\Game3d\Events\SafeArea;

/**
 * How tall the phone's bottom bar is, in dp, from the game3d element's
 * SafeArea event, so the screen's popups sit centred between the bars
 * (components/ui/popup).
 */
trait KnowsTheBars
{
    public float $bottomBar = 0.0;

    /**
     * @param  array<string, float|int>  $insets
     * @param  list<array<string, float|int>>  $cutouts
     */
    #[On(SafeArea::class)]
    public function onSafeArea(float $width = 0.0, float $height = 0.0, array $insets = [], array $cutouts = []): void
    {
        $this->bottomBar = max(0.0, (float) ($insets['bottom'] ?? 0.0));
    }
}
