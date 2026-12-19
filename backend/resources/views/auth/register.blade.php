<x-layouts.guest :title="__('panel.auth.register_title')" wide>
    <form method="POST" action="{{ route('register') }}" class="card space-y-4" novalidate>
        @csrf
        <h1>{{ __('panel.auth.register_title') }}</h1>
        <div class="grid grid-cols-2 gap-4">
            <x-field name="name" :label="__('panel.auth.your_name')" autocomplete="name" />
            <x-field name="phone" :label="__('panel.common.phone')" type="tel" ltr :hint="__('panel.auth.phone_hint')" />
            <x-field name="store_name" :label="__('panel.auth.store_name')" />
            <x-field name="commercial_reg_no" :label="__('panel.auth.commercial_reg_no')" ltr />
            <x-city-select />
            <x-field name="delivery_address" :label="__('panel.auth.pickup_address')" />
            <x-field name="password" :label="__('panel.auth.password')" type="password" :hint="__('panel.auth.password_hint')" autocomplete="new-password" />
            <x-field name="password_confirmation" :label="__('panel.auth.password_confirmation')" type="password" autocomplete="new-password" />
        </div>
        <div>
            <label class="flex min-h-12 items-center gap-3 text-sm">
                <input type="checkbox" name="terms" value="1" class="size-5 accent-asphalt" @checked(old('terms'))>
                <span>
                    {{ __('panel.auth.terms_before') }}
                    <a class="font-semibold underline" href="{{ route('terms') }}" target="_blank">{{ __('panel.auth.terms') }}</a>
                    {{ __('panel.auth.and') }}<a class="font-semibold underline" href="{{ route('privacy') }}" target="_blank">{{ __('panel.auth.privacy') }}</a>
                </span>
            </label>
            @error('terms') <p class="error">{{ $message }}</p> @enderror
        </div>
        <button class="btn btn-primary w-full">{{ __('panel.auth.create') }}</button>
        <p class="text-sm">{{ __('panel.auth.have_account') }} <a class="font-semibold underline" href="{{ route('login') }}">{{ __('panel.auth.login') }}</a></p>
    </form>
</x-layouts.guest>
