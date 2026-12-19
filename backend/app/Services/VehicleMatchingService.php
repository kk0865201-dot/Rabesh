<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\Part;
use App\Models\Vehicle;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class VehicleMatchingService
{
    /** The linked lists, in order (FR-4.1). API name => column. */
    public const LEVELS = [
        'make' => 'make',
        'model' => 'model',
        'year' => 'model_year',
        'engine' => 'engine',
        'trim' => 'trim',
        'fuel_type' => 'fuel_type',
    ];

    /** Only values that exist for the earlier choices. */
    public function options(string $level, array $chosen): array
    {
        $column = self::LEVELS[$level];
        $query = Vehicle::query()->toBase();

        foreach (self::LEVELS as $name => $col) {
            if ($name === $level) {
                break;
            }
            if (filled($chosen[$name] ?? null)) {
                $query->where($col, $chosen[$name]);
            }
        }

        return $query->distinct()->orderBy($column)->pluck($column)->all();
    }

    public function find(array $spec): Vehicle
    {
        $query = Vehicle::query();
        foreach (self::LEVELS as $name => $column) {
            $query->where($column, $spec[$name]);
        }

        return $query->first() ?? throw new ApiException('VEHICLE_NOT_LISTED', 404);
    }

    /** The four stages of Milestone 3, section 3.8. */
    public function search(Vehicle $vehicle, int $categoryId, array $filters = []): LengthAwarePaginator
    {
        return Part::query()
            ->select('parts.*')
            ->join('compatibilities', 'compatibilities.part_id', '=', 'parts.id')
            ->join('users as m', 'm.id', '=', 'parts.merchant_id')
            ->where('compatibilities.vehicle_id', $vehicle->id)
            ->where('parts.category_id', $categoryId)
            ->where('parts.quantity', '>', 0)
            ->visible()
            ->tap(fn ($query) => CatalogueFilters::apply($query, $filters))
            ->with(['merchant', 'category', 'photos'])
            ->orderByDesc('m.rating')
            ->orderBy('parts.price')
            ->orderBy('parts.id')
            ->paginate(20);
    }
}
