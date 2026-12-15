<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sanctum token abilities.  Usage: ->middleware('api.can:requests:create')
 * A token is issued with only the abilities of its owner's role (least privilege).
 */
class EnsureTokenCan
{
    public function handle(Request $request, Closure $next, string ...$abilities): Response
    {
        $user = $request->user();

        foreach ($abilities as $ability) {
            if ($user && $user->tokenCan($ability)) {
                return $next($request);
            }
        }

        return response()->json(['message' => __('This token is not allowed to do that.')], 403);
    }
}
