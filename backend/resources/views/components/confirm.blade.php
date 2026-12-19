@props(['action', 'label', 'title' => null, 'method' => 'POST', 'reason' => false, 'variant' => 'secondary'])
{{-- Every action that changes something for someone else asks first. --}}
<span x-data="{ missing: false }">
    <button type="button" class="btn btn-{{ $variant }}" @click="$refs.dialog.showModal()">{{ $label }}</button>
    <dialog x-ref="dialog" class="dialog">
        <form method="POST" action="{{ $action }}" novalidate
              @if ($reason) @submit="if (! $refs.reason.value.trim()) { $event.preventDefault(); missing = true }" @endif>
            @csrf
            @method($method)
            <h2 class="mb-3">{{ $title ?? $label }}</h2>
            {{ $slot }}
            @if ($reason)
                <label class="label">{{ __('panel.common.reason') }}
                    <textarea x-ref="reason" name="reason" rows="3" maxlength="255" class="input mt-1"></textarea>
                </label>
                <p class="error" x-show="missing" x-cloak>{{ __('validation.required', ['attribute' => __('panel.common.reason')]) }}</p>
            @endif
            <div class="mt-4 flex justify-end gap-2">
                <button type="button" class="btn btn-secondary" @click="$refs.dialog.close()">{{ __('panel.common.cancel') }}</button>
                <button class="btn btn-primary">{{ __('panel.common.confirm') }}</button>
            </div>
        </form>
    </dialog>
</span>
