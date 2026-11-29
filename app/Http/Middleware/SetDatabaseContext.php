<?php

namespace App\Http\Middleware;

use App\Support\DbContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Runs on every web request, after the session is started. */
class SetDatabaseContext
{
    public function handle(Request $request, Closure $next): Response
    {
        DbContext::set($request->user());

        return $next($request);
    }
}
