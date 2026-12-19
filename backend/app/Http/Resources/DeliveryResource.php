<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** What a driver needs for one task (FR-8.1). */
class DeliveryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $order = $this->order;

        return [
            'id' => $this->id,
            'status' => ['value' => $this->status->value, 'label' => $this->status->label()],
            'order_number' => $order->order_number,
            'cash_due' => $order->total,
            'cash_collected' => $this->cash_collected,
            'failure_reason' => $this->failure_reason,
            'pickup' => [
                'store_name' => $order->merchant->store_name,
                'city' => $order->merchant->city,
                'address' => $order->merchant->delivery_address,
                'phone' => $order->merchant->phone,
            ],
            'dropoff' => [
                'name' => $order->customer->name,
                'phone' => $order->customer->phone,
                'city' => $order->customer->city,
                'address' => $order->delivery_address,
            ],
            'items' => $order->items->map(fn ($item) => ['name' => $item->part->name, 'quantity' => $item->quantity]),
        ];
    }
}
