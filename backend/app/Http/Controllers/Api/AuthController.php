<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AccountService;
use App\Services\PasswordRecoveryService;
use App\Support\Rules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/**
 * @group Authentication
 */
class AuthController extends Controller
{
    /**
     * Register
     *
     * Customers and drivers get a token at once. Merchants wait for approval.
     *
     * @unauthenticated
     */
    public function register(Request $request, AccountService $accounts)
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(['customer', 'merchant', 'driver'])],
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', Rules::PHONE, 'unique:users,phone'],
            'password' => ['required', Rules::password()],
            'city' => ['required', Rule::in(array_keys(config('rabesh.cities')))],
            'delivery_address' => ['nullable', 'string', 'max:255'],
            'store_name' => ['required_if:role,merchant', 'nullable', 'string', 'max:120'],
            'commercial_reg_no' => ['required_if:role,merchant', 'nullable', 'string', 'max:40', 'unique:users,commercial_reg_no'],
            'terms' => ['accepted'],
        ]);

        $user = $accounts->register($data, app()->getLocale());

        return response()->json([
            'data' => new UserResource($user),
            'token' => $user->isActive() ? $user->createToken('app')->plainTextToken : null,
        ], 201);
    }

    /**
     * Log in
     *
     * @unauthenticated
     */
    public function login(Request $request)
    {
        $data = $request->validate([
            'phone' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('phone', $data['phone'])->first();

        // One message for both cases, so numbers cannot be probed (UC-02 E1).
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw new ApiException('INVALID_CREDENTIALS', 401);
        }
        if (! $user->isActive()) {
            throw new ApiException('ACCOUNT_'.strtoupper($user->status->value), 403);
        }

        return response()->json([
            'data' => new UserResource($user),
            'token' => $user->createToken('app')->plainTextToken,
        ]);
    }

    /**
     * Log out
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        $request->user()->update(['device_token' => null]);

        return response()->noContent();
    }

    /**
     * Request a password reset code
     *
     * In development the code is written to the log.
     *
     * @unauthenticated
     */
    public function sendCode(Request $request, PasswordRecoveryService $recovery)
    {
        $data = $request->validate(['phone' => ['required', Rules::PHONE]]);
        $recovery->sendCode($data['phone']);

        return response()->noContent();
    }

    /**
     * Set a new password with the code
     *
     * @unauthenticated
     */
    public function resetPassword(Request $request, PasswordRecoveryService $recovery)
    {
        $data = $request->validate([
            'phone' => ['required', Rules::PHONE],
            'code' => ['required', 'digits:6'],
            'password' => ['required', Rules::password()],
        ]);
        $recovery->reset($data['phone'], $data['code'], $data['password']);

        return response()->noContent();
    }
}
