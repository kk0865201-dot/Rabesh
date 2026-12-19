<?php

namespace App\Http\Controllers\Web;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function home(Request $request)
    {
        return redirect()->route(match ($request->user()?->role) {
            Role::Merchant => 'merchant.dashboard',
            Role::Admin => 'admin.dashboard',
            default => 'login',
        });
    }

    public function terms()
    {
        return view('pages.legal', ['page' => 'terms']);
    }

    public function privacy()
    {
        return view('pages.legal', ['page' => 'privacy']);
    }

    /** Saved in the session, and in users.locale when logged in. */
    public function language(Request $request, string $locale)
    {
        $request->session()->put('locale', $locale);
        $request->user()?->update(['locale' => $locale]);

        return back();
    }
}
