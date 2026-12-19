<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * A token unused for TOKEN_IDLE_MINUTES is deleted (FR-2.2).
 * Runs before auth:sanctum, which would otherwise refresh last_used_at first.
 */
class EnsureTokenActive
{
    public function handle(Request $request, Closure $next)
    {
        $bearer = $request->bearerToken();
        $token = $bearer ? PersonalAccessToken::findToken($bearer) : null;
        $limit = now()->subMinutes(config('rabesh.token_idle_minutes'));

        if ($token && ($token->last_used_at ?? $token->created_at)->lt($limit)) {
            $token->delete();
            throw new ApiException('TOKEN_EXPIRED', 401);
        }

        return $next($request);
    }
}
