<?php

namespace App\Http\Controllers\Web;

use App\Enums\Role;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccountService;
use App\Services\PasswordRecoveryService;
use App\Support\Rules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/** Login, merchant registration and password recovery for the control panel. */
class AuthController extends Controller
{
    public function loginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'phone' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [], __('panel.attributes'));

        $user = User::where('phone', $data['phone'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw new ApiException('INVALID_CREDENTIALS', 401);
        }
        if (! $user->isActive()) {
            throw new ApiException('ACCOUNT_'.strtoupper($user->status->value), 403);
        }
        if (! in_array($user->role, [Role::Merchant, Role::Admin], true)) {
            throw new ApiException('WRONG_ROLE_WEB', 403);
        }

        Auth::login($user);
        $request->session()->regenerate();

        // A language chosen on the login page is kept for the account.
        if ($locale = $request->session()->get('locale')) {
            $user->update(['locale' => $locale]);
        }
        $request->session()->put('locale', $user->locale);

        return redirect()->route('home');
    }

    public function logout(Request $request)
    {
        $locale = app()->getLocale();
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put('locale', $locale);

        return redirect()->route('login');
    }

    public function registerForm()
    {
        return view('auth.register');
    }

    public function register(Request $request, AccountService $accounts)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', Rules::PHONE, 'unique:users,phone'],
            'password' => ['required', 'confirmed', Rules::password()],
            'city' => ['required', Rule::in(array_keys(config('rabesh.cities')))],
            'store_name' => ['required', 'string', 'max:120'],
            'commercial_reg_no' => ['required', 'string', 'max:40', 'unique:users,commercial_reg_no'],
            'delivery_address' => ['required', 'string', 'max:255'],
            'terms' => ['accepted'],
        ], [], __('panel.attributes'));

        $accounts->register([...$data, 'role' => Role::Merchant->value], app()->getLocale());

        return redirect()->route('login')->with('status', __('panel.auth.pending_notice'));
    }

    public function forgotForm()
    {
        return view('auth.forgot', ['phone' => session('reset_phone')]);
    }

    public function sendCode(Request $request, PasswordRecoveryService $recovery)
    {
        $data = $request->validate(['phone' => ['required', Rules::PHONE]], [], __('panel.attributes'));
        $recovery->sendCode($data['phone']);
        $request->session()->put('reset_phone', $data['phone']);

        return redirect()->route('password.forgot')->with('status', __('panel.auth.code_sent'));
    }

    public function reset(Request $request, PasswordRecoveryService $recovery)
    {
        $data = $request->validate([
            'phone' => ['required', Rules::PHONE],
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', Rules::password()],
        ], [], __('panel.attributes'));
        $recovery->reset($data['phone'], $data['code'], $data['password']);
        $request->session()->forget('reset_phone');

        return redirect()->route('login')->with('status', __('panel.auth.password_updated'));
    }
}
