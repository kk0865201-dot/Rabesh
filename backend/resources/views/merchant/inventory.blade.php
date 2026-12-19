@php
    $sortLink = fn (string $column) => route('merchant.inventory', [...request()->except('page'), 'sort' => $column, 'dir' => $sort === $column && $dir === 'asc' ? 'desc' : 'asc']);
    $arrow = fn (string $column) => $sort === $column ? ($dir === 'asc' ? '↑' : '↓') : '';
@endphp
<x-layouts.panel :title="__('panel.nav.inventory')">
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <form method="GET" class="flex flex-wrap items-end gap-2">
            <input name="q" value="{{ request('q') }}" class="input !w-56" placeholder="{{ __('panel.inventory.search_hint') }}" aria-label="{{ __('panel.common.search') }}">
            <select name="category" class="input !w-40" aria-label="{{ __('panel.inventory.category') }}">
                <option value="">{{ __('panel.inventory.all_categories') }}</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->translatedName() }}</option>
                @endforeach
            </select>
            <select name="status" class="input !w-32" aria-label="{{ __('panel.common.status') }}">
                <option value="">{{ __('panel.common.all') }}</option>
                @foreach ($statuses as $option)
                    <option value="{{ $option->value }}" @selected(request('status') === $option->value)>{{ $option->label() }}</option>
                @endforeach
            </select>
            <button class="btn btn-secondary">{{ __('panel.common.filter') }}</button>
        </form>
        <a class="btn btn-primary" href="{{ route('merchant.parts.create') }}">
            <span class="material-symbols-outlined" aria-hidden="true">add</span>{{ __('panel.inventory.add') }}
        </a>
    </div>

    @if ($parts->isEmpty())
        <x-empty icon="inventory_2">{{ request()->anyFilled(['q', 'category', 'status']) ? __('panel.common.none') : __('panel.inventory.empty') }}</x-empty>
    @else
        <div class="card overflow-x-auto !p-0">
            <table class="table">
                <thead>
                    <tr>
                        <th><a href="{{ $sortLink('name') }}">{{ __('panel.inventory.part') }} {{ $arrow('name') }}</a></th>
                        <th><a href="{{ $sortLink('price') }}">{{ __('panel.inventory.price') }} {{ $arrow('price') }}</a></th>
                        <th><a href="{{ $sortLink('quantity') }}">{{ __('panel.inventory.quantity') }} {{ $arrow('quantity') }}</a></th>
                        <th>{{ __('panel.common.status') }}</th>
                        <th>{{ __('panel.common.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($parts as $part)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    @if ($photo = $part->photos->first())
                                        <img src="{{ asset('storage/'.$photo->file_path) }}" alt="" class="size-12 shrink-0 rounded-lg object-cover">
                                    @endif
                                    <div>
                                        <p class="font-semibold">{{ $part->name }}</p>
                                        <p class="text-xs text-steel">{{ $part->category->translatedName() }} · {{ $part->condition_grade->label() }}</p>
                                        @if ($part->oem_number) <p class="text-xs text-steel" dir="ltr">{{ $part->oem_number }}</p> @endif
                                    </div>
                                </div>
                            </td>
                            <td><x-money :value="$part->price" /></td>
                            <td dir="ltr" class="text-start">{{ $part->quantity }}</td>
                            <td><x-badge :status="$part->status" /></td>
                            <td>
                                @if ($part->in_open_order)
                                    <span class="flex items-center gap-1 text-xs text-steel">
                                        <span class="material-symbols-outlined !text-base" aria-hidden="true">lock</span>{{ __('panel.inventory.locked') }}
                                    </span>
                                @elseif ($part->status === App\Enums\PartStatus::Published)
                                    <div class="flex gap-2">
                                        <a class="btn btn-secondary" href="{{ route('merchant.parts.edit', $part) }}">{{ __('panel.common.edit') }}</a>
                                        <x-confirm :action="route('merchant.parts.withdraw', $part)" :label="__('panel.inventory.withdraw')" variant="danger">
                                            <p>{{ __('panel.inventory.withdraw_confirm') }}</p>
                                        </x-confirm>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $parts->links('components.pagination') }}
    @endif
</x-layouts.panel>
