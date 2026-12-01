<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Native\Mobile\UI\NativeUIServiceProvider;
use Vipertecpro\Game3d\Game3dServiceProvider;

/**
 * The NativePHP plugins compiled into the app: the EDGE elements
 * (mobile-ui) and the game3d engine. `php artisan native:plugin:register`
 * edits this list; NativePHP reads it at build time.
 */
final class NativeServiceProvider extends ServiceProvider
{
    /**
     * Only plugins listed here are compiled into native builds, so a
     * transitive dependency cannot add one without consent.
     *
     * @return array<int, class-string<ServiceProvider>>
     */
    public function plugins(): array
    {
        return [
            NativeUIServiceProvider::class,
            Game3dServiceProvider::class,
        ];
    }
}
