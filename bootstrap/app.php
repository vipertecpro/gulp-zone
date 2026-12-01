<?php

declare(strict_types=1);

use Illuminate\Foundation\Application;

/*
| Gulp Zone has no web pages, API or console routes of its own: every screen
| is a NativePHP screen in routes/mobile.php, which NativePHP loads itself.
*/

return Application::configure(basePath: dirname(__DIR__))
    ->withMiddleware()
    ->withExceptions()
    ->create();
