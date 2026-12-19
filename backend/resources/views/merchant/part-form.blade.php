@php
    $editing = $part->exists;
    $title = __('panel.listing.'.($editing ? 'edit' : 'create'));
    // Return to the first step that has an error.
    $step = $errors->hasAny(['photos', 'photos.*']) ? 2 : ($errors->hasAny(['vehicles', 'vehicles.*']) ? 3 : 1);
    $config = [
        'step' => $step, 'vehicles' => $vehicles, 'selected' => $selected,
        'existing' => $editing ? $part->photos->count() : 0,
        'removed' => array_map('intval', (array) old('remove_photos', [])),
        'maxPhotos' => config('rabesh.max_photos_per_part'), 'maxBytes' => config('rabesh.max_photo_kb') * 1024,
        'messages' => ['type' => __('panel.listing.photo_type'), 'size' => __('panel.listing.photo_size'), 'count' => __('panel.listing.photo_count')],
    ];
    $required = fn (string $key) => __('validation.required', ['attribute' => __('panel.attributes.'.$key)]);
@endphp
<x-layouts.panel :title="$title">
    <form method="POST" enctype="multipart/form-data" novalidate x-data="listingForm(@js($config))" @input="delete missing[$event.target.name]" @change="delete missing[$event.target.name]"
          action="{{ $editing ? route('merchant.parts.update', $part) : route('merchant.parts.store') }}" class="mx-auto max-w-3xl">
        @csrf
        @if ($editing) @method('PUT') @endif
        @if ($errors->any()) <p class="mb-4 text-sm font-medium text-red-700">{{ __('panel.listing.photos_again') }}</p> @endif

        <ol class="mb-4 flex gap-2">
            @foreach (['details', 'photos', 'vehicles'] as $index => $name)
                <li class="flex-1">
                    <button type="button" class="flex min-h-12 w-full cursor-pointer items-center gap-2 border-b-4 px-2 text-sm font-semibold"
                            :class="step === {{ $index + 1 }} ? 'border-signal' : 'border-gray-200 text-steel'"
                            @click="step > {{ $index + 1 }} && (step = {{ $index + 1 }})">
                        <span dir="ltr">{{ $index + 1 }}</span> {{ __('panel.listing.'.$name) }}
                    </button>
                </li>
            @endforeach
        </ol>

        <section class="card space-y-4" x-show="step === 1" x-ref="step1">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <x-field name="name" :label="__('panel.listing.name')" :value="$part->name" data-required maxlength="150" />
                    <p class="error" x-show="missing.name" x-cloak>{{ $required('name') }}</p>
                </div>
                <x-field name="oem_number" :label="__('panel.listing.oem')" :value="$part->oem_number" ltr maxlength="60" />
                <div>
                    <label class="label" for="category_id">{{ __('panel.inventory.category') }}</label>
                    <select id="category_id" name="category_id" class="input" data-required>
                        <option value="">{{ __('panel.common.choose') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('category_id', $part->category_id) == $category->id)>{{ $category->translatedName() }}</option>
                        @endforeach
                    </select>
                    <p class="error" x-show="missing.category_id" x-cloak>{{ $required('category_id') }}</p>
                    @error('category_id') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="condition_grade">{{ __('panel.inventory.condition') }}</label>
                    <select id="condition_grade" name="condition_grade" class="input" data-required>
                        <option value="">{{ __('panel.common.choose') }}</option>
                        @foreach ($conditions as $condition)
                            <option value="{{ $condition->value }}" @selected(old('condition_grade', $part->condition_grade?->value) === $condition->value)>{{ $condition->label() }}</option>
                        @endforeach
                    </select>
                    <p class="error" x-show="missing.condition_grade" x-cloak>{{ $required('condition_grade') }}</p>
                    @error('condition_grade') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <x-field name="price" :label="__('panel.listing.price')" :value="$part->price === null ? null : number_format($part->price / 1000, 3, '.', '')" ltr inputmode="decimal" data-required />
                    <p class="error" x-show="missing.price" x-cloak>{{ $required('price') }}</p>
                </div>
                <div>
                    <x-field name="quantity" :label="__('panel.listing.quantity')" :value="$part->quantity ?? 1" ltr inputmode="numeric" data-required />
                    <p class="error" x-show="missing.quantity" x-cloak>{{ $required('quantity') }}</p>
                </div>
            </div>
            <div>
                <label class="label" for="description">{{ __('panel.listing.description') }}</label>
                <textarea id="description" name="description" rows="4" maxlength="2000" class="input" data-required>{{ old('description', $part->description) }}</textarea>
                <p class="error" x-show="missing.description" x-cloak>{{ $required('description') }}</p>
                @error('description') <p class="error">{{ $message }}</p> @enderror
            </div>
        </section>

        <section class="card space-y-4" x-show="step === 2" x-cloak x-ref="step2">
            <p class="text-sm text-steel">{{ __('panel.listing.photos_hint') }}</p>
            @if ($editing)
                <h2>{{ __('panel.listing.current_photos') }}</h2>
                <div class="flex flex-wrap gap-3">
                    @foreach ($part->photos as $photo)
                        <label class="block text-center text-sm">
                            <img src="{{ asset('storage/'.$photo->file_path) }}" alt="" class="size-28 rounded-lg object-cover" :class="removed.includes({{ $photo->id }}) && 'opacity-30'">
                            <span class="mt-1 flex min-h-12 items-center justify-center gap-2">
                                <input type="checkbox" name="remove_photos[]" value="{{ $photo->id }}" x-model.number="removed" class="size-5 accent-asphalt">
                                {{ __('panel.listing.remove') }}
                            </span>
                        </label>
                    @endforeach
                </div>
            @endif
            <input type="file" name="photos[]" multiple accept="image/jpeg,image/png" class="sr-only" x-ref="files" @change="pickPhotos">
            <button type="button" class="btn btn-secondary" @click="$refs.files.click()">
                <span class="material-symbols-outlined" aria-hidden="true">add_photo_alternate</span>{{ __('panel.listing.choose_photos') }}
            </button>
            <p class="error" x-show="photoError" x-text="photoError" x-cloak></p>
            @error('photos') <p class="error">{{ $message }}</p> @enderror
            @error('photos.*') <p class="error">{{ $message }}</p> @enderror
            <div class="flex flex-wrap gap-3">
                <template x-for="preview in previews" :key="preview.url">
                    <img :src="preview.url" :alt="preview.name" class="size-28 rounded-lg object-cover">
                </template>
            </div>
        </section>

        <section class="card space-y-4" x-show="step === 3" x-cloak x-ref="step3">
            <p class="text-sm text-steel">{{ __('panel.listing.vehicles_hint') }}</p>
            <div class="grid grid-cols-3 gap-3">
                @foreach (['make' => 'make', 'model' => 'model', 'year' => 'year', 'engine' => 'engine', 'trim' => 'trim', 'fuel' => 'fuel_type'] as $key => $label)
                    <label class="label">{{ __('panel.listing.'.$label) }}
                        <select class="input mt-1" @change="choose('{{ $key }}', $event.target.value)" :disabled="options('{{ $key }}').length === 0">
                            <option value="">{{ __('panel.common.choose') }}</option>
                            <template x-for="option in options('{{ $key }}')" :key="option.value">
                                <option :value="option.value" x-text="option.label" :selected="pick.{{ $key }} === option.value"></option>
                            </template>
                        </select>
                    </label>
                @endforeach
            </div>
            <button type="button" class="btn btn-secondary" :disabled="! chosen" :class="! chosen && 'opacity-50'" @click="addVehicle">{{ __('panel.listing.add_vehicle') }}</button>
            <p class="text-sm text-steel" x-show="selected.length === 0">{{ __('panel.listing.no_vehicle') }}</p>
            @error('vehicles') <p class="error">{{ $message }}</p> @enderror
            <ul class="flex flex-wrap gap-2">
                <template x-for="id in selected" :key="id">
                    <li class="flex items-center gap-2 rounded-full border-2 border-signal ps-3 text-sm">
                        <span class="material-symbols-outlined !text-base text-green-700" aria-hidden="true">check_circle</span>
                        <bdi x-text="describe(id)"></bdi>
                        <input type="hidden" name="vehicles[]" :value="id">
                        <button type="button" class="size-10 cursor-pointer" @click="removeVehicle(id)" aria-label="{{ __('panel.listing.remove') }}">✕</button>
                    </li>
                </template>
            </ul>
        </section>

        <div class="mt-4 flex justify-between gap-3">
            <button type="button" class="btn btn-secondary" x-show="step > 1" x-cloak @click="step -= 1">{{ __('panel.common.back') }}</button>
            <a class="btn btn-secondary" x-show="step === 1" href="{{ route('merchant.inventory') }}">{{ __('panel.common.cancel') }}</a>
            <button type="button" class="btn btn-primary" x-show="step < 3" @click="next">{{ __('panel.common.next') }}</button>
            <button class="btn btn-primary" x-show="step === 3" x-cloak>{{ __('panel.listing.'.($editing ? 'save_changes' : 'publish')) }}</button>
        </div>
    </form>
</x-layouts.panel>
