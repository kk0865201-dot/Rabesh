<x-layouts.guest :title="__('panel.auth.forgot_title')">
    <form method="POST" action="{{ route('password.code') }}" class="card space-y-4" novalidate>
        @csrf
        <h1>{{ __('panel.auth.forgot_title') }}</h1>
        <p class="text-sm text-steel">{{ __('panel.auth.forgot_text') }}</p>
        <x-field name="phone" :label="__('panel.common.phone')" type="tel" :value="$phone" ltr />
        <button class="btn {{ $phone ? 'btn-secondary' : 'btn-primary' }} w-full">{{ __('panel.auth.send_code') }}</button>
    </form>
    @if ($phone)
        <form method="POST" action="{{ route('password.reset') }}" class="card mt-4 space-y-4" novalidate>
            @csrf
            <input type="hidden" name="phone" value="{{ $phone }}">
            <x-field name="code" :label="__('panel.auth.code')" ltr inputmode="numeric" maxlength="6" autocomplete="one-time-code" />
            <x-field name="password" :label="__('panel.auth.new_password')" type="password" :hint="__('panel.auth.password_hint')" autocomplete="new-password" />
            <x-field name="password_confirmation" :label="__('panel.auth.password_confirmation')" type="password" autocomplete="new-password" />
            <button class="btn btn-primary w-full">{{ __('panel.auth.set_password') }}</button>
        </form>
    @endif
    <p class="mt-4 text-center text-sm"><a class="font-semibold underline" href="{{ route('login') }}">{{ __('panel.auth.back_to_login') }}</a></p>
</x-layouts.guest>
