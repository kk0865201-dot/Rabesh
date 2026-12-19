<x-layouts.panel :title="__('panel.nav.reference')">
    <nav class="mb-4 flex gap-1">
        @foreach (['categories', 'vehicles'] as $name)
            <a class="tab {{ $tab === $name ? 'tab-active' : '' }}" href="{{ route('admin.reference', ['tab' => $name]) }}">{{ __('panel.reference.'.$name) }}</a>
        @endforeach
    </nav>

    @if ($tab === 'categories')
        <form method="POST" action="{{ route('admin.categories.store') }}" class="card mb-4 flex flex-wrap items-end gap-2" novalidate>
            @csrf
            <label class="label flex-1">{{ __('panel.reference.category_name') }}
                <input name="name" maxlength="100" class="input mt-1" dir="auto">
            </label>
            <button class="btn btn-primary">{{ __('panel.reference.add_category') }}</button>
        </form>
        <div class="card !p-0">
            <table class="table">
                <thead><tr><th>{{ __('panel.reference.category_name') }}</th><th>{{ __('panel.reference.parts_count') }}</th><th>{{ __('panel.common.actions') }}</th></tr></thead>
                <tbody>
                    @foreach ($categories as $category)
                        <tr>
                            <td>{{ $category->translatedName() }}</td>
                            <td dir="ltr" class="text-start">{{ $category->parts_count }}</td>
                            <td>
                                <div class="flex gap-2">
                                    <x-confirm :action="route('admin.categories.update', $category)" method="PUT" :label="__('panel.common.edit')" :title="__('panel.reference.edit_category')">
                                        <label class="label">{{ __('panel.reference.category_name') }}
                                            <input name="name" value="{{ $category->name }}" maxlength="100" class="input mt-1" dir="auto">
                                        </label>
                                    </x-confirm>
                                    @if ($category->parts_count === 0)
                                        <x-confirm :action="route('admin.categories.destroy', $category)" method="DELETE" :label="__('panel.common.delete')" variant="danger">
                                            <p>{{ __('panel.reference.delete_confirm') }} {{ $category->translatedName() }}</p>
                                        </x-confirm>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <form method="GET" class="flex gap-2">
                <input type="hidden" name="tab" value="vehicles">
                <select name="make" class="input !w-44" aria-label="{{ __('panel.listing.make') }}">
                    <option value="">{{ __('panel.reference.all_makes') }}</option>
                    @foreach ($makes as $make)
                        <option value="{{ $make }}" @selected(request('make') === $make)>{{ $make }}</option>
                    @endforeach
                </select>
                <button class="btn btn-secondary">{{ __('panel.common.filter') }}</button>
            </form>
            <x-confirm :action="route('admin.vehicles.store')" :label="__('panel.reference.add_vehicle')" variant="primary">
                <x-vehicle-fields :fuels="$fuels" />
            </x-confirm>
        </div>
        <div class="card overflow-x-auto !p-0">
            <table class="table">
                <thead>
                    <tr>
                        @foreach (['make', 'model', 'year', 'engine', 'trim', 'fuel_type'] as $column)
                            <th>{{ __('panel.listing.'.$column) }}</th>
                        @endforeach
                        <th>{{ __('panel.reference.parts_count') }}</th>
                        <th>{{ __('panel.common.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($vehicles as $vehicle)
                        <tr>
                            <td>{{ $vehicle->make }}</td><td>{{ $vehicle->model }}</td><td>{{ $vehicle->model_year }}</td>
                            <td dir="ltr" class="text-start">{{ $vehicle->engine }}</td><td>{{ $vehicle->trim }}</td><td>{{ $vehicle->fuel_type->label() }}</td>
                            <td dir="ltr" class="text-start">{{ $vehicle->parts_count }}</td>
                            <td>
                                {{-- A vehicle that listings use stays as it is. --}}
                                @if ($vehicle->parts_count === 0)
                                    <div class="flex gap-2">
                                        <x-confirm :action="route('admin.vehicles.update', $vehicle)" method="PUT" :label="__('panel.common.edit')" :title="__('panel.reference.edit_vehicle')">
                                            <x-vehicle-fields :fuels="$fuels" :vehicle="$vehicle" />
                                        </x-confirm>
                                        <x-confirm :action="route('admin.vehicles.destroy', $vehicle)" method="DELETE" :label="__('panel.common.delete')" variant="danger">
                                            <p>{{ __('panel.reference.delete_confirm') }} <bdi>{{ $vehicle->make }} {{ $vehicle->model }} {{ $vehicle->model_year }}</bdi></p>
                                        </x-confirm>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $vehicles->links('components.pagination') }}
    @endif
</x-layouts.panel>
