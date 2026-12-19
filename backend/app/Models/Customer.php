<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;

class Customer extends User
{
    protected static function booted(): void
    {
        static::addGlobalScope('role', fn (Builder $query) => $query->where('users.role', Role::Customer->value));
        static::creating(fn (self $user) => $user->role = Role::Customer);
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'customer_id');
    }

    public function favourites()
    {
        return $this->belongsToMany(Part::class, 'favourites', 'customer_id', 'part_id')->withTimestamps();
    }

    public function reviews()
    {
        return $this->hasMany(Review::class, 'customer_id');
    }

    public function consultations()
    {
        return $this->hasMany(Consultation::class, 'customer_id');
    }
}
