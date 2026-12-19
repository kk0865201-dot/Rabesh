<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\Administrator;
use App\Models\Category;
use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;

/** Part categories and vehicles (FR-12.4). Data that listings use is never removed. */
class ReferenceDataService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function saveCategory(?Category $category, string $name, Administrator $admin): Category
    {
        $action = $category ? 'category.updated' : 'category.created';
        $category ??= new Category;
        $category->fill(['name' => $name])->save();
        $this->audit->log($admin, $action, $category);

        return $category;
    }

    public function deleteCategory(Category $category, Administrator $admin): void
    {
        if ($category->parts()->withTrashed()->exists()) {
            throw new ApiException('CATEGORY_IN_USE');
        }
        $this->audit->log($admin, 'category.deleted', $category);
        $category->delete();
    }

    public function saveVehicle(?Vehicle $vehicle, array $data, Administrator $admin): Vehicle
    {
        if ($vehicle) {
            $this->assertUnused($vehicle);
        }
        if (Vehicle::where($data)->when($vehicle, fn ($q) => $q->whereKeyNot($vehicle->id))->exists()) {
            throw new ApiException('VEHICLE_EXISTS');
        }

        $action = $vehicle ? 'vehicle.updated' : 'vehicle.created';
        $vehicle ??= new Vehicle;
        $vehicle->fill($data)->save();
        $this->audit->log($admin, $action, $vehicle);

        return $vehicle;
    }

    public function deleteVehicle(Vehicle $vehicle, Administrator $admin): void
    {
        $this->assertUnused($vehicle);
        $this->audit->log($admin, 'vehicle.deleted', $vehicle);
        $vehicle->delete();
    }

    /** Changing a linked vehicle would silently change which cars a part fits. */
    private function assertUnused(Vehicle $vehicle): void
    {
        if (DB::table('compatibilities')->where('vehicle_id', $vehicle->id)->exists()) {
            throw new ApiException('VEHICLE_IN_USE');
        }
    }
}
