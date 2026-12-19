<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;

class DeliveryDriver extends User
{
    protected static function booted(): void
    {
        static::addGlobalScope('role', fn (Builder $query) => $query->where('users.role', Role::Driver->value));
        static::creating(fn (self $user) => $user->role = Role::Driver);
    }

    public function deliveries()
    {
        return $this->hasMany(Delivery::class, 'driver_id');
    }
}
