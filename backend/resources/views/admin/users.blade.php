<x-layouts.panel :title="__('panel.nav.users')">
    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <input name="q" value="{{ request('q') }}" class="input !w-64" placeholder="{{ __('panel.users.search_hint') }}" aria-label="{{ __('panel.common.search') }}">
        <select name="role" class="input !w-40" aria-label="{{ __('panel.users.role') }}">
            <option value="">{{ __('panel.common.all') }}</option>
            @foreach ($roles as $option)
                <option value="{{ $option->value }}" @selected($role === $option)>{{ $option->label() }}</option>
            @endforeach
        </select>
        <select name="status" class="input !w-44" aria-label="{{ __('panel.common.status') }}">
            <option value="">{{ __('panel.common.all') }}</option>
            @foreach ($statuses as $option)
                <option value="{{ $option->value }}" @selected($status === $option)>{{ $option->label() }}</option>
            @endforeach
        </select>
        <button class="btn btn-secondary">{{ __('panel.common.filter') }}</button>
    </form>

    @if ($users->isEmpty())
        <x-empty icon="group">{{ __('panel.common.none') }}</x-empty>
    @else
        <div class="card overflow-x-auto !p-0">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('panel.common.name') }}</th>
                        <th>{{ __('panel.users.role') }}</th>
                        <th>{{ __('panel.common.city') }}</th>
                        <th>{{ __('panel.common.status') }}</th>
                        <th>{{ __('panel.common.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $account)
                        <tr>
                            <td>
                                <p class="font-semibold">{{ $account->store_name ?: $account->name }}</p>
                                @if ($account->store_name)
                                    <p class="text-xs text-steel">{{ $account->name }} · <span dir="ltr">{{ $account->commercial_reg_no }}</span></p>
                                @endif
                                <p class="text-xs text-steel"><span dir="ltr">{{ $account->phone }}</span></p>
                                <p class="text-xs text-steel">{{ __('panel.users.registered') }}: <x-time :value="$account->created_at" /></p>
                            </td>
                            <td>{{ $account->role->label() }}</td>
                            <td><x-city :value="$account->city" /></td>
                            <td><x-badge :status="$account->status" /></td>
                            <td>
                                <div class="flex flex-wrap gap-2">
                                    @if ($account->role === App\Enums\Role::Merchant && $account->status === App\Enums\AccountStatus::Pending)
                                        <x-confirm :action="route('admin.users.act', [$account, 'approve'])" :label="__('panel.users.approve')" variant="primary">
                                            <p>{{ $account->store_name }}</p>
                                        </x-confirm>
                                        <x-confirm :action="route('admin.users.act', [$account, 'reject'])" :label="__('panel.users.reject')" :title="__('panel.users.reject_title')" variant="danger" reason>
                                            <p class="mb-3">{{ $account->store_name }}</p>
                                        </x-confirm>
                                    @elseif ($account->role !== App\Enums\Role::Admin && $account->status === App\Enums\AccountStatus::Active)
                                        <x-confirm :action="route('admin.users.act', [$account, 'suspend'])" :label="__('panel.users.suspend')" :title="__('panel.users.suspend_title')" variant="danger" reason>
                                            <p class="mb-3">{{ $account->store_name ?: $account->name }}</p>
                                        </x-confirm>
                                    @elseif ($account->status === App\Enums\AccountStatus::Suspended)
                                        <x-confirm :action="route('admin.users.act', [$account, 'reinstate'])" :label="__('panel.users.reinstate')">
                                            <p>{{ $account->store_name ?: $account->name }}</p>
                                        </x-confirm>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $users->links('components.pagination') }}
    @endif
</x-layouts.panel>
