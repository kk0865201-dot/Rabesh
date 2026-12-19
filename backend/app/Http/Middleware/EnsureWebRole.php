<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Checked on every panel request (FR-2.3). An account that was suspended
 * after logging in is logged out at its next click (FR-12.3).
 */
class EnsureWebRole
{
    public function handle(Request $request, Closure $next, string $role)
    {
        $user = $request->user();

        if (! $user->isActive()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();

            return redirect()->route('login')->with('error', __('errors.ACCOUNT_'.strtoupper($user->status->value)));
        }

        abort_unless($user->role->value === $role, 403);

        return $next($request);
    }
}
