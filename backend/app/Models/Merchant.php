<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;

class Merchant extends User
{
    protected static function booted(): void
    {
        static::addGlobalScope('role', fn (Builder $query) => $query->where('users.role', Role::Merchant->value));
        static::creating(fn (self $user) => $user->role = Role::Merchant);
    }

    public function parts()
    {
        return $this->hasMany(Part::class, 'merchant_id');
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'merchant_id');
    }

    public function consultations()
    {
        return $this->hasMany(Consultation::class, 'merchant_id');
    }
}
