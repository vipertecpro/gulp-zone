<?php

declare(strict_types=1);

use App\NativeComponents\Home;
use App\NativeComponents\Play;
use App\NativeComponents\Results;
use App\NativeComponents\Splash;
use Illuminate\Support\Facades\Route;

/*
| Gulp Zone's screens: Splash opens the app and hands over to Home, which
| starts a round; Play hands its result to Results, which plays again or
| goes back Home. Skins and Levels arrive in the next phases.
*/

Route::native('/', Splash::class);
Route::native('/home', Home::class);
Route::native('/play', Play::class);
Route::native('/results', Results::class);
