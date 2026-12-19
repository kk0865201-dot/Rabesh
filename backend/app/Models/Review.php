<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $fillable = ['order_id', 'customer_id', 'rating', 'comment', 'is_hidden'];

    protected function casts(): array
    {
        return ['rating' => 'integer', 'is_hidden' => 'boolean'];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
