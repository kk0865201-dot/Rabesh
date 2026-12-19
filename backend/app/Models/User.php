<?php

namespace App\Models;

use App\Enums\AccountStatus;
use App\Enums\Role;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * One table for all four roles (single-table inheritance). A row loaded from
 * the database becomes a Customer, Merchant, DeliveryDriver or Administrator.
 */
class User extends Authenticatable
{
    use HasApiTokens, SoftDeletes;

    protected $table = 'users';

    // The ERD has no remember_token column.
    protected $rememberTokenName = '';

    protected $fillable = [
        'role', 'name', 'phone', 'password', 'city', 'status', 'locale', 'delivery_address',
        'store_name', 'commercial_reg_no', 'rating', 'is_available', 'device_token',
    ];

    protected $hidden = ['password', 'device_token'];

    protected function casts(): array
    {
        return [
            'role' => Role::class,
            'status' => AccountStatus::class,
            'password' => 'hashed',
            'rating' => 'float',
            'is_available' => 'boolean',
        ];
    }

    public function newFromBuilder($attributes = [], $connection = null)
    {
        $attributes = (array) $attributes;
        $class = static::class;

        if ($class === self::class && isset($attributes['role'])) {
            $class = Role::from($attributes['role'])->modelClass();
        }

        $model = (new $class)->newInstance([], true);
        $model->setRawAttributes($attributes, true);
        $model->setConnection($connection ?: $this->getConnectionName());
        $model->fireModelEvent('retrieved', false);

        return $model;
    }

    // Tokens and other polymorphic links always point at "User".
    public function getMorphClass()
    {
        return self::class;
    }

    public function getForeignKey()
    {
        return 'user_id';
    }

    public function isActive(): bool
    {
        return $this->status === AccountStatus::Active;
    }
}
