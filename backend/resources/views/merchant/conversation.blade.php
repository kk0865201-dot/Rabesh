<x-layouts.panel :title="$consultation->customer->name">
    <div class="mx-auto max-w-2xl">
        <p class="mb-3 flex items-center justify-between gap-3 text-sm">
            <a class="btn btn-secondary" href="{{ route('merchant.consultations') }}">{{ __('panel.common.back') }}</a>
            @if ($consultation->part) <span>{{ __('panel.chat.about') }}: <strong>{{ $consultation->part->name }}</strong></span> @endif
        </p>
        <div class="card space-y-3">
            @forelse ($messages as $message)
                @php $mine = $message->sender_id === auth()->id(); @endphp
                <div class="flex {{ $mine ? 'justify-end' : 'justify-start' }}">
                    <div class="max-w-md rounded-xl px-4 py-2 text-sm {{ $mine ? 'bg-asphalt text-white' : 'bg-concrete' }}">
                        @if ($message->body) <p dir="auto" class="whitespace-pre-line">{{ $message->body }}</p> @endif
                        @if ($message->photo_path)
                            <a href="{{ $message->photoUrl() }}" target="_blank"><img src="{{ $message->photoUrl() }}" alt="{{ __('panel.chat.photo_alt') }}" class="mt-1 max-h-48 rounded-lg"></a>
                        @endif
                        <x-time :value="$message->created_at" class="mt-1 block text-xs opacity-70" />
                    </div>
                </div>
            @empty
                <p class="text-center text-sm text-steel">{{ __('panel.chat.no_messages') }}</p>
            @endforelse
        </div>
        <p class="hint">{{ __('panel.chat.refresh') }}</p>
        <form method="POST" action="{{ route('merchant.consultations.reply', $consultation) }}" enctype="multipart/form-data" class="card mt-3 space-y-3" novalidate x-data="{ file: '' }">
            @csrf
            <label class="label">{{ __('panel.chat.message') }}
                <textarea name="body" rows="3" maxlength="1000" dir="auto" class="input mt-1">{{ old('body') }}</textarea>
            </label>
            <input type="file" name="photo" accept="image/jpeg,image/png" class="sr-only" x-ref="file" @change="file = $event.target.files[0]?.name ?? ''">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <button type="button" class="btn btn-secondary" @click="$refs.file.click()">
                        <span class="material-symbols-outlined" aria-hidden="true">add_photo_alternate</span>{{ __('panel.chat.photo') }}
                    </button>
                    <bdi class="text-sm text-steel" x-text="file"></bdi>
                </div>
                <button class="btn btn-primary">{{ __('panel.chat.send') }}</button>
            </div>
        </form>
    </div>
</x-layouts.panel>
