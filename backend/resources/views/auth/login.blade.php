<x-layouts.guest :title="__('panel.auth.login_title')">
    <form method="POST" action="{{ route('login') }}" class="card space-y-4" novalidate>
        @csrf
        <h1>{{ __('panel.auth.login_title') }}</h1>
        <p class="text-sm text-steel">{{ __('panel.tagline') }}</p>
        <x-field name="phone" :label="__('panel.common.phone')" type="tel" ltr autocomplete="username" />
        <x-field name="password" :label="__('panel.auth.password')" type="password" autocomplete="current-password" />
        <button class="btn btn-primary w-full">{{ __('panel.auth.login') }}</button>
        <div class="flex justify-between text-sm font-medium">
            <a class="underline" href="{{ route('register') }}">{{ __('panel.auth.register_link') }}</a>
            <a class="underline" href="{{ route('password.forgot') }}">{{ __('panel.auth.forgot_link') }}</a>
        </div>
    </form>
</x-layouts.guest>
