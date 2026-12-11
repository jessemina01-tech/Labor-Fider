<?php

use App\Http\Middleware\EnsureAccountActive;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\SetDatabaseContext;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Route middleware aliases used in routes/web.php
        $middleware->alias([
            'role'   => EnsureUserHasRole::class,    // role:admin | role:customer,admin ...
            'active' => EnsureAccountActive::class,  // blocks deactivated accounts
        ]);

        // After session/auth are available, tell PostgreSQL who is calling (RLS).
        $middleware->web(append: [SetDatabaseContext::class, SetLocale::class]);

        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/dashboard');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
