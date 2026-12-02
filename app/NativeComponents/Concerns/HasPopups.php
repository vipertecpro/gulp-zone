<?php

declare(strict_types=1);

namespace App\NativeComponents\Concerns;

/**
 * A screen with popups (components/ui/popup), drawn in the screen itself.
 * A tap on a popup's scrim, or on its card's empty space, lands here and
 * does nothing, so it never reaches the screen behind the popup.
 */
trait HasPopups
{
    public function stayOnPopup(): void {}
}
