<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * The database holds DECIMAL(10,3) dinars; the code and the API use whole dirhams.
 */
class Money implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?int
    {
        return $value === null ? null : self::toDirhams($value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : self::toDinars((int) $value);
    }

    public static function toDirhams(string|float $dinars): int
    {
        return (int) round(((float) $dinars) * 1000);
    }

    public static function toDinars(int $dirhams): string
    {
        return number_format($dirhams / 1000, 3, '.', '');
    }
}
