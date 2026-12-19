<?php

namespace App\Services;

use App\Contracts\SmsGateway;
use App\Exceptions\ApiException;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

/** A six-digit code, kept hashed for 10 minutes (FR-2.5). */
class PasswordRecoveryService
{
    private const MAX_TRIES = 5;

    public function __construct(private readonly SmsGateway $sms) {}

    /** Says nothing about whether the number is registered. */
    public function sendCode(string $phone): void
    {
        if (! $user = User::where('phone', $phone)->first()) {
            return;
        }

        $code = (string) random_int(100000, 999999);
        Cache::put($this->key($phone), ['hash' => Hash::make($code), 'tries' => 0], now()->addMinutes(10));
        $this->sms->send($phone, __('notifications.otp', ['code' => $code], $user->locale));
    }

    public function reset(string $phone, string $code, string $password): void
    {
        $entry = Cache::get($this->key($phone));
        $user = User::where('phone', $phone)->first();

        if (! $entry || ! $user || $entry['tries'] >= self::MAX_TRIES) {
            throw new ApiException('INVALID_CODE');
        }
        if (! Hash::check($code, $entry['hash'])) {
            Cache::put($this->key($phone), [...$entry, 'tries' => $entry['tries'] + 1], now()->addMinutes(10));
            throw new ApiException('INVALID_CODE');
        }

        Cache::forget($this->key($phone));
        $user->update(['password' => $password]);
        $user->tokens()->delete();
    }

    private function key(string $phone): string
    {
        return 'otp:'.$phone;
    }
}
