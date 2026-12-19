<?php

namespace App\Providers;

use App\Contracts\SmsGateway;
use App\Services\LogSmsGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Only the log driver exists for now; a real SMS provider would be chosen here.
        $this->app->bind(SmsGateway::class, LogSmsGateway::class);
    }

    public function boot(): void
    {
        // 5 tries a minute for each phone number and address (FR-2.4).
        foreach (['login', 'otp'] as $name) {
            RateLimiter::for($name, fn (Request $request) => Limit::perMinute(5)
                ->by($request->input('phone').'|'.$request->ip()));
        }

        JsonResource::wrap('data');
    }
}
