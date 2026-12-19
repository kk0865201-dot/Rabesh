@props(['title', 'wide' => false])
<x-layouts.base :title="$title">
    <header class="flex items-center justify-between bg-asphalt px-6 py-3 text-white">
        <a href="{{ route('home') }}" class="text-xl font-bold">{{ __('panel.app_name') }}</a>
        <x-language-switch />
    </header>
    <main class="mx-auto w-full {{ $wide ? 'max-w-2xl' : 'max-w-md' }} px-4 py-10">
        <x-flash />
        {{ $slot }}
        <p class="mt-6 flex justify-center gap-4 text-sm text-steel">
            <a class="underline" href="{{ route('terms') }}">{{ __('panel.auth.terms') }}</a>
            <a class="underline" href="{{ route('privacy') }}">{{ __('panel.auth.privacy') }}</a>
        </p>
    </main>
</x-layouts.base>
