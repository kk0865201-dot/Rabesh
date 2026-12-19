@php $name = fn (string $action) => __('panel.audit.actions.'.str_replace('.', '_', $action)); @endphp
<x-layouts.panel :title="__('panel.nav.audit')">
    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <select name="action" class="input !w-56" aria-label="{{ __('panel.audit.action') }}">
            <option value="">{{ __('panel.audit.all_actions') }}</option>
            @foreach ($actions as $action)
                <option value="{{ $action }}" @selected(request('action') === $action)>{{ $name($action) }}</option>
            @endforeach
        </select>
        <input name="q" value="{{ request('q') }}" class="input !w-56" placeholder="{{ __('panel.audit.user') }}" aria-label="{{ __('panel.audit.user') }}">
        <button class="btn btn-secondary">{{ __('panel.common.filter') }}</button>
    </form>
    @if ($entries->isEmpty())
        <x-empty icon="history">{{ __('panel.common.none') }}</x-empty>
    @else
        <div class="card overflow-x-auto !p-0">
            <table class="table">
                <thead><tr><th>{{ __('panel.common.date') }}</th><th>{{ __('panel.audit.user') }}</th><th>{{ __('panel.audit.action') }}</th><th>{{ __('panel.audit.target') }}</th></tr></thead>
                <tbody>
                    @foreach ($entries as $entry)
                        <tr>
                            <td><x-time :value="$entry->created_at" /></td>
                            <td>{{ $entry->user->name }}<p class="text-xs text-steel">{{ $entry->user->role->label() }}</p></td>
                            <td>{{ $name($entry->action) }}</td>
                            <td>{{ __('panel.audit.targets.'.$entry->target_type) }} <span dir="ltr">#{{ $entry->target_id }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $entries->links('components.pagination') }}
    @endif
</x-layouts.panel>
