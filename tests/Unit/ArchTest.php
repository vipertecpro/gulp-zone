<?php

declare(strict_types=1);

/*
| The repo's rules, checked: strict types everywhere, final classes in the
| app, no debug output left behind, and game rules that stay plain PHP.
*/

test('every class declares strict types', function (): void {
    expect(['App', 'Database', 'Tests'])->toUseStrictTypes();
});

test('the app\'s classes are final', function (): void {
    expect('App')->classes()->toBeFinal();
});

test('no debug output is left behind', function (): void {
    expect(['dd', 'dump', 'ddd', 'ray', 'var_dump', 'print_r', 'var_export', 'error_log', 'phpinfo', 'debug_zval_dump', 'debug_print_backtrace'])
        ->not->toBeUsed();
});

test('the game rules stay plain PHP: no framework or plugin calls', function (): void {
    expect('App\Game')
        ->not->toUse(['Illuminate', 'Native', 'Vipertecpro', 'app', 'resolve', 'config', 'env', 'event', 'logger', 'now', 'cache', 'session']);
});

it('declares strict types in every PHP file, classes or not', function (): void {
    $root = dirname(__DIR__, 2);
    $missing = [];
    foreach (['app', 'bootstrap', 'config', 'database', 'routes', 'tests'] as $folder) {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("{$root}/{$folder}", FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            $path = $file instanceof SplFileInfo ? $file->getPathname() : '';
            if (! str_ends_with($path, '.php') || str_ends_with($path, '.blade.php') || str_contains($path, '/bootstrap/cache/')) {
                continue;
            }
            if (! str_contains((string) file_get_contents($path), 'declare(strict_types=1);')) {
                $missing[] = substr($path, strlen($root) + 1);
            }
        }
    }

    expect($missing)->toBe([]);
});
