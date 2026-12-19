<?php

namespace App\Enums;

use App\Models\Administrator;
use App\Models\Customer;
use App\Models\DeliveryDriver;
use App\Models\Merchant;

enum Role: string
{
    use HasLabel;

    case Customer = 'customer';
    case Merchant = 'merchant';
    case Driver = 'driver';
    case Admin = 'admin';

    public function modelClass(): string
    {
        return match ($this) {
            self::Customer => Customer::class,
            self::Merchant => Merchant::class,
            self::Driver => DeliveryDriver::class,
            self::Admin => Administrator::class,
        };
    }

    protected function translationKey(): string
    {
        return 'role';
    }
}
