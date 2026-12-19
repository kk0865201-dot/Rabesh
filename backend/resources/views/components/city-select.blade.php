@props(['value' => null])
<div>
    <label class="label" for="city">{{ __('panel.common.city') }}</label>
    <select id="city" name="city" class="input">
        <option value="">{{ __('panel.common.choose') }}</option>
        @foreach (array_keys(config('rabesh.cities')) as $city)
            <option value="{{ $city }}" @selected(old('city', $value) === $city)>{{ __('cities.'.$city) }}</option>
        @endforeach
    </select>
    @error('city') <p class="error">{{ $message }}</p> @enderror
</div>
