<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Consultation extends Model
{
    protected $fillable = ['customer_id', 'merchant_id', 'part_id'];

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id')->withTrashed();
    }

    public function merchant()
    {
        return $this->belongsTo(Merchant::class, 'merchant_id')->withTrashed();
    }

    public function part()
    {
        return $this->belongsTo(Part::class)->withTrashed();
    }

    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    public function latestMessage()
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    public function involves(User $user): bool
    {
        return $user->id === $this->customer_id || $user->id === $this->merchant_id;
    }
}
