<x-layouts.panel :title="__('panel.nav.orders')">
    <nav class="mb-4 flex flex-wrap gap-1">
        <a class="tab {{ $status ? '' : 'tab-active' }}" href="{{ route('merchant.orders') }}">{{ __('panel.common.all') }}</a>
        @foreach ($statuses as $option)
            <a class="tab {{ $status === $option ? 'tab-active' : '' }}" href="{{ route('merchant.orders', ['status' => $option->value]) }}">{{ $option->label() }}</a>
        @endforeach
    </nav>

    @forelse ($orders as $order)
        <article class="card mb-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <h2 dir="ltr">{{ $order->order_number }}</h2>
                    <x-badge :status="$order->status" />
                </div>
                <x-time :value="$order->created_at" class="text-sm text-steel" />
            </div>
            <dl class="mt-3 grid grid-cols-3 gap-3 text-sm">
                <div><dt class="text-steel">{{ __('panel.orders.customer') }}</dt><dd>{{ $order->customer->name }}</dd></div>
                <div><dt class="text-steel">{{ __('panel.orders.delivery_city') }}</dt><dd><x-city :value="$order->customer->city" /></dd></div>
                <div><dt class="text-steel">{{ __('panel.orders.total') }}</dt><dd class="font-bold"><x-money :value="$order->total" /></dd></div>
            </dl>
            <ul class="mt-3 border-t border-gray-100 pt-3 text-sm">
                @foreach ($order->items as $item)
                    <li class="flex justify-between gap-3">
                        <span>{{ $item->part->name }} <span dir="ltr">× {{ $item->quantity }}</span></span>
                        <x-money :value="$item->unit_price * $item->quantity" />
                    </li>
                @endforeach
            </ul>
            @if ($order->delivery)
                <p class="mt-2 text-sm text-steel">{{ __('panel.orders.driver') }}: {{ $order->delivery->driver->name }} · <span dir="ltr">{{ $order->delivery->driver->phone }}</span></p>
            @endif
            @if ($order->reject_reason)
                <p class="mt-2 text-sm text-red-800">{{ __('panel.common.reason') }}: {{ $order->reject_reason }}</p>
            @endif
            @if ($order->status === App\Enums\OrderStatus::Pending)
                <div class="mt-3 flex justify-end gap-2">
                    <x-confirm :action="route('merchant.orders.reject', $order)" :label="__('panel.orders.reject')" :title="__('panel.orders.reject_title')" variant="danger" reason />
                    <x-confirm :action="route('merchant.orders.accept', $order)" :label="__('panel.orders.accept')" variant="primary">
                        <p dir="ltr" class="text-start">{{ $order->order_number }}</p>
                    </x-confirm>
                </div>
            @elseif ($order->status === App\Enums\OrderStatus::Accepted)
                <div class="mt-3 flex justify-end">
                    <x-confirm :action="route('merchant.orders.prepare', $order)" :label="__('panel.orders.prepare')" variant="primary">
                        <p dir="ltr" class="text-start">{{ $order->order_number }}</p>
                    </x-confirm>
                </div>
            @endif
        </article>
    @empty
        <x-empty icon="receipt_long">{{ __('panel.orders.empty') }}</x-empty>
    @endforelse
    {{ $orders->links('components.pagination') }}
</x-layouts.panel>
