<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'status' => ['value' => $this->status->value, 'label' => $this->status->label()],
            'subtotal' => $this->subtotal,
            'delivery_fee' => $this->delivery_fee,
            'total' => $this->total,
            'delivery_address' => $this->delivery_address,
            'reject_reason' => $this->reject_reason,
            'created_at' => $this->created_at?->toIso8601String(),
            'merchant' => $this->whenLoaded('merchant', fn () => [
                'id' => $this->merchant->id,
                'store_name' => $this->merchant->store_name,
            ]),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'part_id' => $item->part_id,
                'name' => $item->part->name,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'line_total' => $item->unit_price * $item->quantity,
            ])),
            'delivery' => $this->whenLoaded('delivery', fn () => $this->delivery ? [
                'status' => ['value' => $this->delivery->status->value, 'label' => $this->delivery->status->label()],
                'driver_name' => $this->delivery->driver->name,
                'driver_phone' => $this->delivery->driver->phone,
                'delivered_at' => $this->delivery->delivered_at?->toIso8601String(),
            ] : null),
            'review' => $this->whenLoaded('review', fn () => $this->review ? [
                'rating' => $this->review->rating,
                'comment' => $this->review->comment,
            ] : null),
            'history' => $this->when($this->history !== null, fn () => $this->history),
        ];
    }
}
