<?php

declare(strict_types=1);

use App\NativeComponents\Play;
use Illuminate\Support\Facades\Route;

/*
| Gulp Zone's screens. Milestone 1 opens straight into a round; splash,
| home, results and the rest arrive in milestone 3.
*/

Route::native('/', Play::class);
