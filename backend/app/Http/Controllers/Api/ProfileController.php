<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Services\AccountService;
use App\Support\Rules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/**
 * @group Profile
 */
class ProfileController extends Controller
{
    /**
     * My profile
     */
    public function show(Request $request)
    {
        return new UserResource($request->user());
    }

    /**
     * Update my profile
     */
    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'city' => ['sometimes', 'required', Rule::in(array_keys(config('rabesh.cities')))],
            'delivery_address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'locale' => ['sometimes', 'required', Rule::in(['ar', 'en'])],
        ]);
        $request->user()->update($data);

        return new UserResource($request->user());
    }

    /**
     * Change my password
     *
     * Other devices are logged out.
     */
    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', Rules::password()],
        ]);
        $user = $request->user();

        if (! Hash::check($data['current_password'], $user->password)) {
            throw new ApiException('WRONG_PASSWORD');
        }

        $user->update(['password' => $data['password']]);
        $user->tokens()->whereKeyNot($user->currentAccessToken()->getKey())->delete();

        return response()->noContent();
    }

    /**
     * Save the device's notification token
     */
    public function deviceToken(Request $request)
    {
        $data = $request->validate(['device_token' => ['required', 'string', 'max:255']]);
        $request->user()->update($data);

        return response()->noContent();
    }

    /**
     * Delete my account
     *
     * Personal data is removed; past orders are kept.
     */
    public function destroy(Request $request, AccountService $accounts)
    {
        $accounts->delete($request->user());

        return response()->noContent();
    }
}
