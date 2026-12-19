<?php

namespace App\Http\Controllers\Web\Merchant;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Support\Rules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        return view('merchant.profile', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'store_name' => ['required', 'string', 'max:120'],
            'city' => ['required', Rule::in(array_keys(config('rabesh.cities')))],
            'delivery_address' => ['required', 'string', 'max:255'],
            'locale' => ['required', Rule::in(['ar', 'en'])],
        ], [], __('panel.attributes'));

        $request->user()->update($data);
        $request->session()->put('locale', $data['locale']);
        app()->setLocale($data['locale']);

        return redirect()->route('merchant.profile')->with('status', __('panel.profile.saved'));
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Rules::password()],
        ], [], __('panel.attributes'));

        if (! Hash::check($data['current_password'], $request->user()->password)) {
            throw new ApiException('WRONG_PASSWORD');
        }

        $request->user()->update(['password' => $data['password']]);
        // Sessions of the mobile app end with the old password.
        $request->user()->tokens()->delete();

        return back()->with('status', __('panel.profile.password_saved'));
    }
}
