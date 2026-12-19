<?php

namespace App\Http\Controllers\Api;

use App\Enums\ConditionGrade;
use App\Enums\FuelType;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\PartResource;
use App\Models\Category;
use App\Models\Part;
use App\Services\CatalogueFilters;
use App\Services\VehicleMatchingService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * @group Catalogue and vehicle search
 */
class CatalogueController extends Controller
{
    /**
     * Delivery cities and fees
     *
     * @unauthenticated
     */
    public function cities()
    {
        return response()->json(['data' => collect(config('rabesh.cities'))
            ->map(fn (int $fee, string $key) => ['key' => $key, 'name' => __('cities.'.$key), 'delivery_fee' => $fee])
            ->values()]);
    }

    /**
     * Part categories
     */
    public function categories()
    {
        return CategoryResource::collection(Category::orderBy('id')->get());
    }

    /**
     * Values for one of the linked vehicle lists
     *
     * Send the earlier choices to narrow the list: make, model, year, engine, trim.
     */
    public function vehicleOptions(Request $request, VehicleMatchingService $matching)
    {
        $data = $request->validate([
            'level' => ['required', Rule::in(array_keys(VehicleMatchingService::LEVELS))],
            'make' => ['nullable', 'string'],
            'model' => ['nullable', 'string'],
            'year' => ['nullable', 'integer'],
            'engine' => ['nullable', 'string'],
            'trim' => ['nullable', 'string'],
        ]);

        $values = $matching->options($data['level'], $data);

        return response()->json(['data' => array_map(fn ($value) => [
            'value' => $value,
            'label' => $data['level'] === 'fuel_type' ? FuelType::from($value)->label() : (string) $value,
        ], $values)]);
    }

    /**
     * Compatible parts for a vehicle
     *
     * Ordered by merchant rating, then price.
     */
    public function byVehicle(Request $request, VehicleMatchingService $matching)
    {
        $data = $request->validate([
            'make' => ['required', 'string'],
            'model' => ['required', 'string'],
            'year' => ['required', 'integer'],
            'engine' => ['required', 'string'],
            'trim' => ['required', 'string'],
            'fuel_type' => ['required', Rule::enum(FuelType::class)],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            ...$this->filterRules(),
        ]);

        $parts = $matching->search($matching->find($data), (int) $data['category_id'], $data);

        if ($parts->total() === 0) {
            throw new ApiException('NO_COMPATIBLE_PARTS', 404);
        }

        return PartResource::collection($parts->withQueryString());
    }

    /**
     * Search and filter the catalogue
     */
    public function index(Request $request)
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer'],
            'make' => ['nullable', 'string'],
            ...$this->filterRules(),
        ]);

        $parts = Part::query()->visible()
            ->when($data['q'] ?? null, function ($query, string $term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $query->where(fn ($q) => $q->where('parts.name', 'like', $like)
                    ->orWhere('parts.oem_number', 'like', $like)
                    ->orWhere('parts.description', 'like', $like));
            })
            ->when($data['category_id'] ?? null, fn ($q, $v) => $q->where('parts.category_id', $v))
            ->when($data['make'] ?? null, fn ($q, $v) => $q->whereHas('vehicles', fn ($w) => $w->where('make', $v)))
            ->tap(fn ($query) => CatalogueFilters::apply($query, $data))
            ->with(['merchant', 'category', 'photos'])
            ->latest('parts.id')
            ->paginate(20);

        return PartResource::collection($parts->withQueryString());
    }

    /**
     * One part with its photos and compatible vehicles
     */
    public function show(int $part)
    {
        $found = Part::query()->visible()->with(['merchant', 'category', 'photos', 'vehicles'])->find($part);

        if (! $found) {
            throw new ApiException(Part::withTrashed()->whereKey($part)->exists() ? 'PART_UNAVAILABLE' : 'NOT_FOUND', 404);
        }

        return new PartResource($found);
    }

    private function filterRules(): array
    {
        return [
            'city' => ['nullable', 'string'],
            'condition' => ['nullable', Rule::enum(ConditionGrade::class)],
            'min_price' => ['nullable', 'integer', 'min:0'],
            'max_price' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
