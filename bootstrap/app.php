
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
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {

        // Trust Railway reverse proxy for HTTPS detection
        $middleware->trustProxies(at: '*');

        // Route middleware aliases
        $middleware->alias([
            'role'        => EnsureUserHasRole::class,
            'active'      => EnsureAccountActive::class,
            'api.context' => SetApiContext::class,
            'api.can'     => EnsureTokenCan::class,
        ]);

        // API responses are always JSON
        $middleware->api(prepend: [ForceJsonResponse::class]);

        // Web middleware: PostgreSQL RLS context and language
        $middleware->web(append: [
            SetDatabaseContext::class,
            SetLocale::class,
        ]);

        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/dashboard');
    })
    ->withExceptions(function (Exceptions $exceptions) {

        // API errors return JSON
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request, Throwable $e) =>
                $request->is('api/*') || $request->expectsJson()
        );

    })->create();
