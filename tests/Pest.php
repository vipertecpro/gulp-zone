<?php

declare(strict_types=1);

use Tests\TestCase;

/*
| Feature tests boot the app (screens, scenes, the level from config);
| unit tests cover the game rules, which need nothing but plain PHP.
*/

pest()->extend(TestCase::class)->in('Feature');
