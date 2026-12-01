<?php

declare(strict_types=1);

use App\NativeComponents\Home;
use App\NativeComponents\LevelSelect;
use App\NativeComponents\Play;
use App\NativeComponents\Results;
use App\NativeComponents\Skins;
use App\NativeComponents\Splash;
use Illuminate\Support\Facades\Route;

/*
| Gulp Zone's screens: Splash opens the app and hands over to Home, which
| starts a round (Timed, Solo) or opens Levels mode's path, whose levels
| start rounds of their own; Play hands its result to Results, which plays
| again, goes on to the next level, or goes back. Skins sells hole skins
| for coins. Battle waits for version 2.
*/

Route::native('/', Splash::class);
Route::native('/home', Home::class);
Route::native('/levels', LevelSelect::class);
Route::native('/play', Play::class);
Route::native('/results', Results::class);
Route::native('/skins', Skins::class);
