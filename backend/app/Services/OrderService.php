<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Exceptions\ApiException;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Part;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * Prices and stock are always read again on the server. One group per merchant.
     *
     * @param  list<array{part_id:int, quantity:int}>  $items
     */
    public function quote(Customer $customer, array $items, bool $lock = false): array
    {
        $wanted = collect($items)->groupBy('part_id')->map(fn ($rows) => (int) $rows->sum('quantity'));

        $parts = Part::query()->visible()->with('merchant')->whereIn('parts.id', $wanted->keys())
            ->orderBy('parts.id')
            ->when($lock, fn ($q) => $q->lockForUpdate())
            ->get()->keyBy('id');

        $problems = $wanted->map(function (int $quantity, $id) use ($parts) {
            $available = $parts->get($id)?->quantity ?? 0;

            return $quantity > $available ? ['part_id' => (int) $id, 'requested' => $quantity, 'available' => $available] : null;
        })->filter()->values();

        if ($problems->isNotEmpty()) {
            throw new ApiException('OUT_OF_STOCK', 422, details: $problems->all());
        }

        $fee = config('rabesh.cities')[$customer->city] ?? max(config('rabesh.cities'));

        $groups = $parts->groupBy('merchant_id')->map(function (Collection $merchantParts) use ($wanted, $fee) {
            $lines = $merchantParts->map(fn (Part $part) => [
                'part_id' => $part->id,
                'name' => $part->name,
                'unit_price' => $part->price,
                'quantity' => $wanted[$part->id],
                'line_total' => $part->price * $wanted[$part->id],
            ])->values();
            $subtotal = $lines->sum('line_total');

            return [
                'merchant' => [
                    'id' => $merchantParts->first()->merchant->id,
                    'store_name' => $merchantParts->first()->merchant->store_name,
                ],
                'items' => $lines->all(),
                'subtotal' => $subtotal,
                'delivery_fee' => $fee,
                'total' => $subtotal + $fee,
            ];
        })->values();

        return [
            'groups' => $groups->all(),
            'grand_total' => $groups->sum('total'),
            'payment_method' => 'cash_on_delivery',
            'currency_unit' => 'dirham',
        ];
    }

    /**
     * Creates one Pending order per merchant and reserves the stock.
     * The same Idempotency-Key never creates a second set of orders.
     *
     * @return array{orders: Collection<int, Order>, replayed: bool}
     */
    public function place(Customer $customer, array $items, ?string $address, string $key): array
    {
        $cacheKey = "orders:idempotency:{$customer->id}:".sha1($key);

        return Cache::lock($cacheKey.':lock', 10)->block(5, function () use ($customer, $items, $address, $cacheKey) {
            if ($ids = Cache::get($cacheKey)) {
                return ['orders' => Order::whereIn('id', $ids)->orderBy('id')->get(), 'replayed' => true];
            }

            $address = $address ?: $customer->delivery_address;
            if (blank($address)) {
                throw new ApiException('ADDRESS_REQUIRED');
            }

            $orders = DB::transaction(function () use ($customer, $items, $address) {
                $quote = $this->quote($customer, $items, lock: true);

                return new EloquentCollection(array_map(function (array $group) use ($customer, $address) {
                    $order = Order::create([
                        'order_number' => $this->nextNumber(),
                        'customer_id' => $customer->id,
                        'merchant_id' => $group['merchant']['id'],
                        'status' => OrderStatus::Pending,
                        'subtotal' => $group['subtotal'],
                        'delivery_fee' => $group['delivery_fee'],
                        'total' => $group['total'],
                        'delivery_address' => $address,
                    ]);

                    foreach ($group['items'] as $line) {
                        $order->items()->create([
                            'part_id' => $line['part_id'],
                            'quantity' => $line['quantity'],
                            'unit_price' => $line['unit_price'],
                        ]);
                        Part::whereKey($line['part_id'])->decrement('quantity', $line['quantity']);
                    }

                    $this->audit->log($customer, 'order.placed', $order);
                    $this->notifications->orderPlaced($order);

                    return $order;
                }, $quote['groups']));
            });

            Cache::put($cacheKey, $orders->pluck('id')->all(), now()->addMinutes(10));

            return ['orders' => $orders, 'replayed' => false];
        });
    }

    public function cancel(Order $order, User $customer): Order
    {
        return $this->transition($order, OrderStatus::Cancelled, $customer, function (Order $locked) {
            $this->restoreStock($locked);
            // A driver who was assigned but has not collected no longer has a task.
            $locked->delivery()->delete();
        });
    }

    public function accept(Order $order, User $merchant): Order
    {
        return $this->transition($order, OrderStatus::Accepted, $merchant);
    }

    public function reject(Order $order, User $merchant, string $reason): Order
    {
        return $this->transition($order, OrderStatus::Rejected, $merchant, function (Order $locked) use ($reason) {
            $locked->reject_reason = $reason;
            $this->restoreStock($locked);
        });
    }

    public function markPrepared(Order $order, User $merchant): Order
    {
        return $this->transition($order, OrderStatus::Prepared, $merchant);
    }

    /** The only place an order's status changes: locked, checked, logged and notified. */
    public function transition(Order $order, OrderStatus $next, User $actor, ?callable $effect = null): Order
    {
        return DB::transaction(function () use ($order, $next, $actor, $effect) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $locked->status->canTransitionTo($next)) {
                throw new ApiException('INVALID_STATUS_CHANGE', 422, ['status' => $locked->status->label()]);
            }

            if ($effect) {
                $effect($locked);
            }
            $locked->status = $next;
            $locked->save();

            $this->audit->log($actor, 'order.'.$next->value, $locked);
            $this->notifications->orderStatusChanged($locked);

            return $locked;
        });
    }

    public function restoreStock(Order $order): void
    {
        foreach ($order->items as $item) {
            Part::withTrashed()->whereKey($item->part_id)->increment('quantity', $item->quantity);
        }
    }

    private function nextNumber(): string
    {
        do {
            $number = 'RB-'.now()->format('ymd').'-'.Str::upper(Str::random(4));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }
}
