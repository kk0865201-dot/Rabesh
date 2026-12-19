<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;

/** The role is checked on the server for every request (FR-2.3). */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();

        if (! $user || ! $user->isActive() || ! in_array($user->role->value, $roles, true)) {
            throw new ApiException('FORBIDDEN', 403);
        }

        return $next($request);
    }
}
