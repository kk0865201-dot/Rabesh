@props(['title'])
@php
    $user = auth()->user();
    $nav = $user->role === App\Enums\Role::Admin
        ? [['admin.dashboard', 'dashboard', 'dashboard'], ['admin.users', 'users', 'group'], ['admin.moderation', 'moderation', 'rule'],
           ['admin.deliveries', 'deliveries', 'local_shipping'], ['admin.reference', 'reference', 'directions_car'], ['admin.audit', 'audit', 'history']]
        : [['merchant.dashboard', 'dashboard', 'dashboard'], ['merchant.inventory', 'inventory', 'inventory_2'], ['merchant.orders', 'orders', 'receipt_long'],
           ['merchant.consultations', 'consultations', 'chat'], ['merchant.profile', 'profile', 'storefront']];
@endphp
<x-layouts.base :title="$title" class="flex min-h-screen">
    <aside class="flex w-56 shrink-0 flex-col bg-asphalt text-white">
        <p class="px-5 py-4 text-xl font-bold">{{ __('panel.app_name') }}</p>
        <div class="road-line mx-5"></div>
        <nav class="flex-1 space-y-1 p-3">
            @foreach ($nav as [$route, $key, $icon])
                @php $active = request()->routeIs($route) || ($key === 'inventory' && request()->routeIs('merchant.parts.*')) || ($key === 'consultations' && request()->routeIs('merchant.consultations.*')); @endphp
                <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif
                   class="flex min-h-12 items-center gap-3 rounded-lg px-3 text-sm font-medium {{ $active ? 'bg-graphite text-white' : 'text-gray-300 hover:bg-graphite' }}">
                    <span class="material-symbols-outlined" aria-hidden="true">{{ $icon }}</span>
                    {{ __('panel.nav.'.$key) }}
                </a>
            @endforeach
        </nav>
        <form method="POST" action="{{ route('logout') }}" class="p-3">
            @csrf
            <button class="flex min-h-12 w-full cursor-pointer items-center gap-3 rounded-lg px-3 text-sm text-gray-300 hover:bg-graphite">
                <span class="material-symbols-outlined rtl:-scale-x-100" aria-hidden="true">logout</span>{{ __('panel.nav.logout') }}
            </button>
        </form>
    </aside>
    <div class="min-w-0 flex-1">
        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 bg-white px-6 py-3">
            <h1>{{ $title }}</h1>
            <div class="flex items-center gap-4">
                <span class="text-sm text-steel">{{ $user->store_name ?: $user->name }}</span>
                <x-language-switch class="text-asphalt" />
            </div>
        </header>
        <main class="p-6">
            <x-flash />
            {{ $slot }}
        </main>
    </div>
</x-layouts.base>
