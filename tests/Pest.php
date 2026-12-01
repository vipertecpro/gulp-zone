<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
| Feature tests boot the app (screens, scenes, the level from config, the
| profile in an in-memory database); unit tests cover the game rules and
| services that need nothing but plain PHP.
*/

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');
