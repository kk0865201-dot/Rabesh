<?php

namespace App\Services;

use App\Enums\DeliveryStatus;
use App\Enums\OrderStatus;
use App\Exceptions\ApiException;
use App\Models\Administrator;
use App\Models\AuditLog;
use App\Models\Delivery;
use App\Models\DeliveryDriver;
use App\Models\Order;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DeliveryService
{
    public function __construct(
        private readonly OrderService $orders,
        private readonly AuditLogger $audit,
        private readonly NotificationService $notifications,
    ) {}

    /** Assigns or reassigns a prepared order (FR-11.3). The order status does not change. */
    public function assign(Order $order, DeliveryDriver $driver, Administrator $admin): Delivery
    {
        return DB::transaction(function () use ($order, $driver, $admin) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $current = $locked->delivery;

            if ($locked->status !== OrderStatus::Prepared
                || ($current && $current->status !== DeliveryStatus::Assigned)) {
                throw new ApiException('ORDER_NOT_ASSIGNABLE');
            }
            if (! $driver->isActive() || ! $driver->is_available) {
                throw new ApiException('DRIVER_UNAVAILABLE');
            }

            $delivery = Delivery::updateOrCreate(
                ['order_id' => $locked->id],
                ['driver_id' => $driver->id, 'assigned_by' => $admin->id, 'status' => DeliveryStatus::Assigned],
            );

            $this->audit->log($admin, 'delivery.assigned', $locked);
            $number = ['number' => $locked->order_number];
            $this->notifications->send($driver, 'delivery_assigned', $number);
            $this->notifications->send($locked->merchant, 'driver_assigned', $number);
            $this->notifications->send($locked->customer, 'driver_assigned', $number);

            return $delivery;
        });
    }

    public function collect(Delivery $delivery): Delivery
    {
        return $this->change($delivery, [DeliveryStatus::Assigned], function (Delivery $locked) {
            $locked->status = DeliveryStatus::OutForDelivery;
            $this->orders->transition($locked->order, OrderStatus::OutForDelivery, $locked->driver);
        });
    }

    public function deliver(Delivery $delivery, int $cashCollected): Delivery
    {
        return $this->change($delivery, $this->onTheRoad(), function (Delivery $locked) use ($cashCollected) {
            $locked->status = DeliveryStatus::Delivered;
            $locked->cash_collected = $cashCollected;
            $locked->delivered_at = now();
            $this->orders->transition($locked->order, OrderStatus::Delivered, $locked->driver);
        });
    }

    public function failAttempt(Delivery $delivery, string $reason): Delivery
    {
        return $this->change($delivery, $this->onTheRoad(), function (Delivery $locked) use ($reason) {
            $locked->status = DeliveryStatus::FailedAttempt;
            $locked->failure_reason = $reason;
            $this->audit->log($locked->driver, 'delivery.failed_attempt', $locked->order);
        });
    }

    public function returnOrder(Delivery $delivery, string $reason): Delivery
    {
        return $this->change($delivery, $this->onTheRoad(), function (Delivery $locked) use ($reason) {
            $locked->status = DeliveryStatus::Returned;
            $locked->failure_reason = $reason;
            $this->orders->transition($locked->order, OrderStatus::Returned, $locked->driver,
                fn (Order $order) => $this->orders->restoreStock($order));
            $this->notifications->send($locked->order->merchant, 'order_returned', ['number' => $locked->order->order_number]);
        });
    }

    /**
     * Orders for the Administrator to review (FR-11.4): the cash differs from
     * the total, or delivery has failed twice or more.
     *
     * @return Collection<int, array{order_id:int, reasons:list<string>}>
     */
    public function flags(): Collection
    {
        $cash = Delivery::query()->join('orders', 'orders.id', '=', 'deliveries.order_id')
            ->whereNotNull('deliveries.cash_collected')
            ->whereColumn('deliveries.cash_collected', '!=', 'orders.total')
            ->pluck('deliveries.order_id');

        $failed = AuditLog::where('action', 'delivery.failed_attempt')
            ->groupBy('target_id')->havingRaw('COUNT(*) >= 2')->pluck('target_id');

        return $cash->merge($failed)->unique()->values()->map(fn ($id) => [
            'order_id' => (int) $id,
            'reasons' => array_values(array_filter([
                $cash->contains($id) ? 'cash_difference' : null,
                $failed->contains($id) ? 'repeated_failed_attempts' : null,
            ])),
        ]);
    }

    private function onTheRoad(): array
    {
        return [DeliveryStatus::OutForDelivery, DeliveryStatus::FailedAttempt];
    }

    private function change(Delivery $delivery, array $from, callable $effect): Delivery
    {
        return DB::transaction(function () use ($delivery, $from, $effect) {
            $locked = Delivery::whereKey($delivery->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, $from, true)) {
                throw new ApiException('INVALID_STATUS_CHANGE', 422, ['status' => $locked->status->label()]);
            }

            $effect($locked);
            $locked->save();

            return $locked;
        });
    }
}
