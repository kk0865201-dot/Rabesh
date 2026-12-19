<?php

use App\Exceptions\ApiException;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureTokenActive;
use App\Http\Middleware\SetLocale;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::get('/health', function () {
                try {
                    DB::select('select 1');

                    return response()->json(['status' => 'ok', 'db' => 'ok']);
                } catch (Throwable) {
                    return response()->json(['status' => 'error', 'db' => 'unreachable'], 503);
                }
            });
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->api(prepend: [SetLocale::class]);
        $middleware->alias(['role' => EnsureRole::class, 'token.active' => EnsureTokenActive::class]);
        // Must run before auth:sanctum, which refreshes the token's last_used_at.
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: EnsureTokenActive::class);
        $middleware->redirectGuestsTo(fn () => null);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Every API error is {code, message}: a fixed code and a translated message.
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*'));
        $exceptions->dontReport(ApiException::class);

        $error = fn (string $code, int $status, array $extra = []) => response()->json(
            ['code' => $code, 'message' => __('errors.'.$code), ...$extra], $status,
        );

        $exceptions->render(fn (ApiException $e) => response()->json(array_filter([
            'code' => $e->errorCode,
            'message' => $e->translatedMessage(),
            'details' => $e->details,
        ]), $e->status));

        $exceptions->render(fn (ValidationException $e, Request $r) => $r->is('api/*')
            ? $error('VALIDATION_FAILED', 422, ['errors' => $e->errors()]) : null);
        $exceptions->render(fn (AuthenticationException $e, Request $r) => $r->is('api/*')
            ? $error('UNAUTHENTICATED', 401) : null);
        $exceptions->render(fn (AccessDeniedHttpException $e, Request $r) => $r->is('api/*')
            ? $error('FORBIDDEN', 403) : null);
        $exceptions->render(fn (NotFoundHttpException $e, Request $r) => $r->is('api/*')
            ? $error('NOT_FOUND', 404) : null);
        $exceptions->render(fn (ThrottleRequestsException $e, Request $r) => $r->is('api/*')
            ? $error('TOO_MANY_REQUESTS', 429)->withHeaders($e->getHeaders()) : null);
    })->create();
