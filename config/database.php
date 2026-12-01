<?php

declare(strict_types=1);

/*
| SQLite only: the one database NativePHP supports. On the phone NativePHP
| sets DB_DATABASE to a file in the app's private storage, kept between
| launches and deleted with the app. On the Mac it is
| database/database.sqlite (git-ignored, and never bundled); the tests use
| an in-memory database (phpunit.xml).
*/

return [

    'default' => env('DB_CONNECTION', 'sqlite'),

    'connections' => [

        'sqlite' => [
            'driver' => 'sqlite',
            'url' => env('DB_URL'),
            'database' => env('DB_DATABASE', database_path('database.sqlite')),
            'prefix' => '',
            'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
            'busy_timeout' => null,
            'journal_mode' => null,
            'synchronous' => null,
            'transaction_mode' => 'DEFERRED',
        ],

    ],

    'migrations' => [
        'table' => 'migrations',
        'update_date_on_publish' => true,
    ],

];
