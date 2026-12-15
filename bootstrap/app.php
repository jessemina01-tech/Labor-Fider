<?php

use App\Http\Middleware\EnsureAccountActive;
use App\Http\Middleware\EnsureTokenCan;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\ForceJsonResponse;
use App\Http\Middleware\SetApiContext;
use App\Http\Middleware\SetDatabaseContext;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',          // REST API (prefix /api), protected by Laravel Sanctum
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Route middleware aliases used in routes/web.php and routes/api.php
        $middleware->alias([
            'role'        => EnsureUserHasRole::class,   // role:admin | role:customer,admin ...
            'active'      => EnsureAccountActive::class, // blocks deactivated accounts (web)
            'api.context' => SetApiContext::class,       // API: tell PostgreSQL who the token belongs to
            'api.can'     => EnsureTokenCan::class,      // API: api.can:requests:create  (Sanctum token ability)
        ]);

        // API answers are always JSON
        $middleware->api(prepend: [ForceJsonResponse::class]);

        // Web: after session/auth are available, tell PostgreSQL who is calling (RLS).
        $middleware->web(append: [SetDatabaseContext::class, SetLocale::class]);

        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/dashboard');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Errors of /api/* are JSON (401, 403, 404, 422) - never an HTML page or a redirect
        $exceptions->shouldRenderJsonWhen(fn (Request $request, Throwable $e) => $request->is('api/*') || $request->expectsJson());
    })->create();
