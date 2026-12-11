<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * Chooses the language of the whole page: English (en) or Tagalog (tl).
 * Remembered in the session and in a cookie, so it survives logout/login.
 */
class SetLocale
{
    /** code => name shown on the language button (always written in its own language) */
    public const SUPPORTED = ['en' => 'English', 'tl' => 'Tagalog'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale') ?? $request->cookie('locale');

        if (! is_string($locale) || ! array_key_exists($locale, self::SUPPORTED)) {
            $locale = config('app.locale', 'en');
        }

        app()->setLocale($locale);   // __() texts, validation messages, pagination
        Carbon::setLocale($locale);  // month names and "2 hours ago"

        return $next($request);
    }
}
