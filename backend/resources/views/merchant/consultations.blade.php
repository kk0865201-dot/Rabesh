<x-layouts.panel :title="__('panel.nav.consultations')">
    @forelse ($consultations as $item)
        <a href="{{ route('merchant.consultations.show', $item) }}"
           class="card mb-3 flex items-center justify-between gap-4 hover:border-asphalt {{ $item->unread_count ? '!border-asphalt !border-s-8' : '' }}">
            <div class="min-w-0">
                <p class="{{ $item->unread_count ? 'font-bold' : 'font-medium' }}">{{ $item->customer->name }}</p>
                @if ($item->part) <p class="text-xs text-steel">{{ __('panel.chat.about') }}: {{ $item->part->name }}</p> @endif
                <p class="truncate text-sm text-steel">{{ $item->latestMessage?->body ?? ($item->latestMessage ? __('panel.chat.photo_alt') : __('panel.chat.no_messages')) }}</p>
            </div>
            <div class="flex shrink-0 items-center gap-3">
                @if ($item->unread_count)
                    <span class="badge bg-asphalt text-white"><span dir="ltr">{{ $item->unread_count }}</span> {{ __('panel.chat.new') }}</span>
                @endif
                <x-time :value="$item->updated_at" class="text-xs text-steel" />
            </div>
        </a>
    @empty
        <x-empty icon="chat">{{ __('panel.chat.empty') }}</x-empty>
    @endforelse
    {{ $consultations->links('components.pagination') }}
</x-layouts.panel>
