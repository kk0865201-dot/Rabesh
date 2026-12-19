@php $available = $drivers->where('is_available', true); @endphp
<x-layouts.panel :title="__('panel.nav.deliveries')">
    <div class="grid items-start gap-4 lg:grid-cols-5">
        <section class="lg:col-span-3">
            <h2 class="mb-3">{{ __('panel.deliveries.queue') }}</h2>
            @forelse ($queue as $order)
                <article class="card mb-3">
                    <div class="flex items-center justify-between gap-2">
                        <h2 dir="ltr">{{ $order->order_number }}</h2>
                        <x-money :value="$order->total" class="font-bold" />
                    </div>
                    <dl class="mt-2 grid grid-cols-2 gap-2 text-sm">
                        <div><dt class="text-steel">{{ __('panel.deliveries.pickup') }}</dt><dd>{{ $order->merchant->store_name }} · <x-city :value="$order->merchant->city" /></dd></div>
                        <div><dt class="text-steel">{{ __('panel.orders.delivery_city') }}</dt><dd><x-city :value="$order->customer->city" /></dd></div>
                    </dl>
                    @if ($order->delivery)
                        <p class="mt-2 text-sm">{{ __('panel.deliveries.assigned_to') }}: <strong>{{ $order->delivery->driver->name }}</strong></p>
                    @endif
                    @if ($available->where('city', $order->customer->city)->isEmpty())
                        <p class="mt-2 flex items-center gap-1 text-sm font-medium text-red-800">
                            <span class="material-symbols-outlined !text-base" aria-hidden="true">flag</span>{{ __('panel.deliveries.no_driver_city') }}
                        </p>
                    @endif
                    <form method="POST" action="{{ route('admin.deliveries.assign', $order) }}" class="mt-3 flex flex-wrap gap-2" novalidate>
                        @csrf
                        <select name="driver_id" class="input !w-auto flex-1" aria-label="{{ __('panel.orders.driver') }}">
                            <option value="">{{ __('panel.deliveries.choose_driver') }}</option>
                            {{-- Drivers in the delivery city come first. --}}
                            @foreach ($available->sortByDesc(fn ($d) => $d->city === $order->customer->city) as $driver)
                                <option value="{{ $driver->id }}" @selected($order->delivery?->driver_id === $driver->id)>{{ $driver->name }} · {{ __('cities.'.$driver->city) }} · {{ $driver->open_count }}</option>
                            @endforeach
                        </select>
                        <button class="btn btn-primary">{{ __('panel.deliveries.'.($order->delivery ? 'reassign' : 'assign')) }}</button>
                    </form>
                </article>
            @empty
                <x-empty icon="local_shipping">{{ __('panel.common.none') }}</x-empty>
            @endforelse
        </section>

        <section class="lg:col-span-2">
            <h2 class="mb-3">{{ __('panel.deliveries.drivers') }}</h2>
            <div class="card !p-0">
                <table class="table">
                    <thead><tr><th>{{ __('panel.common.name') }}</th><th>{{ __('panel.deliveries.workload') }}</th><th>{{ __('panel.deliveries.availability') }}</th></tr></thead>
                    <tbody>
                        @forelse ($drivers as $driver)
                            <tr>
                                <td><p class="font-semibold">{{ $driver->name }}</p><p class="text-xs text-steel"><x-city :value="$driver->city" /></p></td>
                                <td dir="ltr" class="text-start">{{ $driver->open_count }}</td>
                                <td><span class="badge {{ $driver->is_available ? 'bg-green-100 text-green-800' : 'bg-slate-100 text-slate-700' }}">{{ __('panel.deliveries.'.($driver->is_available ? 'available' : 'unavailable')) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="3">{{ __('panel.common.none') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <h2 class="mt-5 mb-3">{{ __('panel.deliveries.progress') }}</h2>
            @forelse ($onTheRoad as $order)
                <div class="card mb-2 text-sm">
                    <p class="flex justify-between gap-2"><strong dir="ltr">{{ $order->order_number }}</strong><x-badge :status="$order->delivery->status" /></p>
                    <p class="text-steel">{{ $order->delivery->driver->name }} · <x-city :value="$order->customer->city" /></p>
                </div>
            @empty
                <p class="text-sm text-steel">{{ __('panel.common.none') }}</p>
            @endforelse
        </section>
    </div>

    <section id="flags" class="mt-6">
        <h2 class="mb-3">{{ __('panel.deliveries.flags') }}</h2>
        @forelse ($flags as $flag)
            @php $order = $flagged[$flag['order_id']] ?? null; @endphp
            @continue(! $order)
            <div class="card mb-2 flex flex-wrap items-center justify-between gap-2 !border-red-300 text-sm">
                <p><strong dir="ltr">{{ $order->order_number }}</strong> · {{ $order->delivery?->driver->name }}</p>
                <p class="font-medium text-red-800">{{ collect($flag['reasons'])->map(fn ($r) => __('panel.deliveries.'.$r))->implode(' · ') }}</p>
                <p>{{ __('panel.orders.total') }}: <x-money :value="$order->total" />
                    @if ($order->delivery?->cash_collected !== null) · {{ __('panel.deliveries.collected_cash') }}: <x-money :value="$order->delivery->cash_collected" /> @endif
                </p>
            </div>
        @empty
            <p class="text-sm text-steel">{{ __('panel.common.none') }}</p>
        @endforelse
    </section>
</x-layouts.panel>
