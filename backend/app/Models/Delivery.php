<?php

namespace App\Models;

use App\Casts\Money;
use App\Enums\DeliveryStatus;
use Illuminate\Database\Eloquent\Model;

class Delivery extends Model
{
    protected $fillable = [
        'order_id', 'driver_id', 'assigned_by', 'status', 'cash_collected', 'failure_reason', 'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => DeliveryStatus::class,
            'cash_collected' => Money::class,
            'delivered_at' => 'datetime',
        ];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function driver()
    {
        return $this->belongsTo(DeliveryDriver::class, 'driver_id')->withTrashed();
    }
}
