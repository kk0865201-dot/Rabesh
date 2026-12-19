<?php

namespace App\Services;

use App\Casts\Money;
use Illuminate\Database\Eloquent\Builder;

/** Filters shared by the vehicle search and the catalogue. Prices arrive in dirhams. */
class CatalogueFilters
{
    public static function apply(Builder $query, array $filters): void
    {
        $query
            ->when($filters['condition'] ?? null, fn ($q, $v) => $q->where('parts.condition_grade', $v))
            ->when(isset($filters['min_price']), fn ($q) => $q->where('parts.price', '>=', Money::toDinars((int) $filters['min_price'])))
            ->when(isset($filters['max_price']), fn ($q) => $q->where('parts.price', '<=', Money::toDinars((int) $filters['max_price'])))
            ->when($filters['city'] ?? null, fn ($q, $v) => $q->whereHas('merchant', fn ($m) => $m->where('users.city', $v)));
    }
}
