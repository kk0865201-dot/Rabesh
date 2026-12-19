<?php

namespace App\Models;

use App\Casts\Money;
use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'order_number', 'customer_id', 'merchant_id', 'status', 'subtotal',
        'delivery_fee', 'total', 'delivery_address', 'reject_reason',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'subtotal' => Money::class,
            'delivery_fee' => Money::class,
            'total' => Money::class,
        ];
    }

    /** Filled by withHistory() for the order detail screen. */
    public ?array $history = null;

    /** Each status the order reached and when, taken from the audit log (FR-6.5). */
    public function withHistory(): static
    {
        $this->history = AuditLog::query()
            ->where('target_type', 'Order')->where('target_id', $this->id)
            ->where('action', 'like', 'order.%')->orderBy('id')->get()
            ->map(function (AuditLog $entry) {
                $value = substr($entry->action, strlen('order.'));
                $status = OrderStatus::tryFrom($value === 'placed' ? 'pending' : $value);

                return ['status' => $status?->value, 'label' => $status?->label(), 'at' => $entry->created_at->toIso8601String()];
            })->all();

        return $this;
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id')->withTrashed();
    }

    public function merchant()
    {
        return $this->belongsTo(Merchant::class, 'merchant_id')->withTrashed();
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function delivery()
    {
        return $this->hasOne(Delivery::class);
    }

    public function review()
    {
        return $this->hasOne(Review::class);
    }
}
