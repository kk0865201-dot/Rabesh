@props(['fuels', 'vehicle' => null])
<div class="grid grid-cols-2 gap-3">
    @foreach (['make' => 'make', 'model' => 'model', 'model_year' => 'year', 'engine' => 'engine', 'trim' => 'trim'] as $name => $label)
        <label class="label">{{ __('panel.listing.'.$label) }}
            <input name="{{ $name }}" value="{{ $vehicle?->{$name} }}" class="input mt-1" dir="ltr">
        </label>
    @endforeach
    <label class="label">{{ __('panel.listing.fuel_type') }}
        <select name="fuel_type" class="input mt-1">
            @foreach ($fuels as $fuel)
                <option value="{{ $fuel->value }}" @selected($vehicle?->fuel_type === $fuel)>{{ $fuel->label() }}</option>
            @endforeach
        </select>
    </label>
</div>
