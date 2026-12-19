<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** The panel's language: the choice kept in the session, else the account's, else Arabic. */
class SetWebLocale
{
    public function handle(Request $request, Closure $next)
    {
        $locale = $request->session()->get('locale') ?? $request->user()?->locale ?? 'ar';
        app()->setLocale(in_array($locale, ['ar', 'en'], true) ? $locale : 'ar');

        return $next($request);
    }
}
