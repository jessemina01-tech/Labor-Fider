<?php

use Illuminate\Support\Str;

/*
|--------------------------------------------------------------------------
| Database configuration (PostgreSQL / Supabase)
|--------------------------------------------------------------------------
| Two connections to the SAME database, with different privileges:
|
|  pgsql        -> role `labor_app` (DML only, subject to Row-Level Security).
|                  Used by the running web application.
|  pgsql_admin  -> owner role (`postgres`). Used ONLY for migrations/seeding:
|                  php artisan migrate --database=pgsql_admin
|
| All credentials come from .env - never hard-code them here.
*/

return [

    'default' => env('DB_CONNECTION', 'pgsql'),

    'connections' => [

        'pgsql' => [
            'driver' => 'pgsql',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '5432'),
            'database' => env('DB_DATABASE', 'postgres'),
            'username' => env('DB_USERNAME', 'labor_app'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => env('DB_SSLMODE', 'require'),   // Supabase requires TLS
        ],

        'pgsql_admin' => [
            'driver' => 'pgsql',
            'url' => env('DB_ADMIN_URL'),
            'host' => env('DB_ADMIN_HOST', env('DB_HOST', '127.0.0.1')),
            'port' => env('DB_ADMIN_PORT', env('DB_PORT', '5432')),
            'database' => env('DB_ADMIN_DATABASE', env('DB_DATABASE', 'postgres')),
            'username' => env('DB_ADMIN_USERNAME', 'postgres'),
            'password' => env('DB_ADMIN_PASSWORD', ''),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => env('DB_SSLMODE', 'require'),
        ],

    ],

    'migrations' => [
        'table' => 'migrations',
        'update_date_on_publish' => true,
    ],

    // Not used by this project (file cache/session, sync queue) but kept so
    // framework code that reads the key does not fail.
    'redis' => [
        'client' => env('REDIS_CLIENT', 'phpredis'),
        'options' => [
            'cluster' => env('REDIS_CLUSTER', 'redis'),
            'prefix' => env('REDIS_PREFIX', Str::slug((string) env('APP_NAME', 'laravel')).'-database-'),
        ],
        'default' => [
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'port' => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_DB', '0'),
        ],
    ],

];
