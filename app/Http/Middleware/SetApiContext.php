<?php

namespace App\Http\Middleware;

use App\Support\DbContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * API counterpart of SetDatabaseContext. Must run AFTER auth:sanctum:
 *  - tells PostgreSQL who owns the token (Row-Level Security then protects the data exactly
 *    like on the website),
 *  - refuses tokens of deactivated accounts,
 *  - answers in English or Tagalog according to the Accept-Language header.
 */
class SetApiContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->getPreferredLanguage(array_keys(SetLocale::SUPPORTED)) ?? 'en';
        app()->setLocale($locale);

        $user = $request->user();
        if ($user) {
            DbContext::set($user);

            if (! $user->is_active) {
                return response()->json(['message' => __('Your account has been deactivated.')], 403);
            }
        }

        return $next($request);
    }
}
