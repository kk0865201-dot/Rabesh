@props(['message'])
<x-layouts.base :title="__('panel.app_name')">
    <main class="mx-auto max-w-md px-4 py-20 text-center">
        <p class="text-lg font-semibold">{{ __($message) }}</p>
        <a class="btn btn-primary mt-6" href="{{ url('/') }}">{{ __('panel.error.home') }}</a>
    </main>
</x-layouts.base>
