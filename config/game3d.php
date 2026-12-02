<?php

declare(strict_types=1);

/*
| What the game3d plugin reads while the app is built.
*/

return [
    // Marked a game in its manifest (android:appCategory), so Android's Game Mode and the
    // phone's own game tools treat it as one. Android 15 then holds it at 60 frames a
    // second unless the player lifts that, which is the rate it runs at anyway.
    'app_category' => 'game',

    // How the app starts, from the very first launch, before PHP boots: upright, with
    // the status and navigation bars hidden (a swipe from an edge shows them a moment).
    'screen' => ['orientation' => 'portrait', 'immersive' => true],

    // The layer behind the launcher icon: public/icon.png's edge colour (art/brand.swift),
    // not NativePHP's white.
    'icon_background' => '#10143a',
];
