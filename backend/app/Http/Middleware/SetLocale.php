<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** The API answers in the language of the Accept-Language header (Arabic by default). */
class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        app()->setLocale($request->getPreferredLanguage(['ar', 'en']) ?? 'ar');

        return $next($request);
    }
}
