<?php

namespace App\Enums;

enum FuelType: string
{
    use HasLabel;

    case Petrol = 'petrol';
    case Diesel = 'diesel';
    case Hybrid = 'hybrid';
    case Electric = 'electric';
    case Lpg = 'lpg';

    protected function translationKey(): string
    {
        return 'fuel_type';
    }
}
