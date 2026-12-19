<x-layouts.panel :title="__('panel.nav.profile')">
    <div class="grid gap-4 lg:grid-cols-2">
        <form method="POST" action="{{ route('merchant.profile.update') }}" class="card space-y-4" novalidate>
            @csrf @method('PUT')
            <h2>{{ __('panel.profile.store') }}</h2>
            <x-field name="name" :label="__('panel.auth.your_name')" :value="$user->name" />
            <x-field name="store_name" :label="__('panel.auth.store_name')" :value="$user->store_name" />
            <x-city-select :value="$user->city" />
            <x-field name="delivery_address" :label="__('panel.auth.pickup_address')" :value="$user->delivery_address" />
            <div>
                <label class="label" for="locale">{{ __('panel.profile.language') }}</label>
                <select id="locale" name="locale" class="input">
                    <option value="ar" @selected($user->locale === 'ar')>العربية</option>
                    <option value="en" @selected($user->locale === 'en')>English</option>
                </select>
            </div>
            <p class="text-sm text-steel">{{ __('panel.common.phone') }}: <span dir="ltr">{{ $user->phone }}</span></p>
            <p class="text-sm text-steel">{{ __('panel.auth.commercial_reg_no') }}: <span dir="ltr">{{ $user->commercial_reg_no }}</span></p>
            <button class="btn btn-primary">{{ __('panel.common.save') }}</button>
        </form>
        <form method="POST" action="{{ route('merchant.profile.password') }}" class="card space-y-4 self-start" novalidate>
            @csrf @method('PUT')
            <h2>{{ __('panel.profile.password') }}</h2>
            <x-field name="current_password" :label="__('panel.profile.current_password')" type="password" autocomplete="current-password" />
            <x-field name="password" :label="__('panel.auth.new_password')" type="password" :hint="__('panel.auth.password_hint')" autocomplete="new-password" />
            <x-field name="password_confirmation" :label="__('panel.auth.password_confirmation')" type="password" autocomplete="new-password" />
            <button class="btn btn-primary">{{ __('panel.profile.password') }}</button>
        </form>
    </div>
</x-layouts.panel>
