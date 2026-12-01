<?php

declare(strict_types=1);

use App\Ui\Theme;

/*
| native-ui's theme tokens and fonts, published from nativephp/mobile-ui.
|
| Gulp Zone is always dark, so the light and dark blocks are the same: the
| palette in App\Ui\Theme, by name (`bg-theme-night`, `text-theme-cream`)
| and as the Material roles native-ui's own controls draw with. Fonts are
| the files in resources/fonts (downloaded with `php artisan native:font`),
| by alias: Lilita One for display, Baloo 2 for numbers, Inter for text.
*/

return [
    'theme' => [
        'light' => Theme::tokens(),
        'dark' => Theme::tokens(),

        // Corner radii (dp).
        'radius-sm' => 6,
        'radius-md' => 12,
        'radius-lg' => Theme::RadiusCard,
        'radius-full' => 9999,

        // Font sizes (sp).
        'font-sm' => 14,
        'font-md' => 16,
        'font-lg' => 20,
        'font-xl' => 26,
    ],

    'fonts' => [
        'default' => 'Inter-Regular',
        Theme::FontText => 'Inter-Regular',
        Theme::FontTextStrong => 'Inter-SemiBold',
        Theme::FontNumber => 'Baloo2-Bold',
        Theme::FontTitle => 'Baloo2-ExtraBold',
        Theme::FontDisplay => 'LilitaOne-Regular',
    ],
];
