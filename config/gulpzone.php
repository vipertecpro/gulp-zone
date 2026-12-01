<?php

declare(strict_types=1);

/*
| Gulp Zone's tuning. Starting values from the design, to tune on a phone.
| Level layouts and prop values live in resources/levels/*.json.
*/

return [
    // The level a new round plays.
    'level' => env('GULPZONE_LEVEL', 'sunset-square'),

    'levels_path' => resource_path('levels'),

    // The hole plays itself: the demo round (later the home screen's attract mode).
    'autoplay' => (bool) env('GULPZONE_AUTOPLAY', false),

    // A thing fits when its footprint is at most this share of the hole's radius.
    'fit_ratio' => 0.9,

    'combo' => [
        // Seconds within which a second swallow raises the multiplier.
        'window' => 1.2,
        'cap' => 5,
    ],

    'hole' => [
        // How far past the rim the mouth reaches, metres.
        'mouth_margin' => 0.15,
        // The lip round the opening slopes down into it (a funnel), so what tips
        // toward the hole slides in: its width (share of the radius plus
        // metres) and its fall per metre across. Low friction lets things slide.
        'lip_share' => 0.5,
        'lip_extra' => 0.3,
        'lip_slope' => 0.45,
        'rim_friction' => 0.15,
        // The apron's width past the opening, as a share of the radius, plus metres.
        'apron_share' => 1.3,
        'apron_extra' => 1.5,
        // The shaft: a share of the radius plus metres, deep enough for the tallest thing that fits.
        'shaft_share' => 3.5,
        'shaft_extra' => 4.0,
        // The shaft wall's thickness, metres.
        'wall' => 0.6,
        // How long a growth eases, seconds (the camera's pitch is the level's).
        'grow_seconds' => 0.6,
        // The stick: view widths of drag for full speed.
        'stick_radius' => 0.08,
        'stick_accel' => 40.0,
    ],
];
