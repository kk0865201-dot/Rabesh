<?php

namespace App\Http\Controllers\Web\Admin;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Merchant;
use App\Models\User;
use App\Services\AccountService;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $role = Role::tryFrom((string) $request->query('role'));
        $status = AccountStatus::tryFrom((string) $request->query('status'));

        return view('admin.users', [
            'role' => $role, 'status' => $status,
            'roles' => Role::cases(), 'statuses' => AccountStatus::cases(),
            'users' => User::query()
                ->when($request->query('q'), fn ($q, $term) => $q->where(fn ($w) => $w
                    ->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")->orWhere('store_name', 'like', "%{$term}%")))
                ->when($role, fn ($q) => $q->where('role', $role->value))
                ->when($status, fn ($q) => $q->where('status', $status->value))
                // Applications waiting for a decision come first.
                ->orderByRaw('status = ? DESC', [AccountStatus::Pending->value])
                ->latest()->latest('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function act(Request $request, User $user, string $action, AccountService $accounts)
    {
        $admin = $request->user();
        $reason = in_array($action, ['reject', 'suspend'], true)
            ? $request->validate(['reason' => ['required', 'string', 'max:255']], [], __('panel.attributes'))['reason']
            : null;

        if (in_array($action, ['approve', 'reject'], true)) {
            abort_unless($user instanceof Merchant, 404);
        }

        match ($action) {
            'approve' => $accounts->approve($user, $admin),
            'reject' => $accounts->reject($user, $admin, $reason),
            'suspend' => $accounts->suspend($user, $admin, $reason),
            'reinstate' => $accounts->reinstate($user, $admin),
        };

        return back()->with('status', __('panel.users.'.['approve' => 'approved', 'reject' => 'rejected', 'suspend' => 'suspended', 'reinstate' => 'reinstated'][$action]));
    }
}
