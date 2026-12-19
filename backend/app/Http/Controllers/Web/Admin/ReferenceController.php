<?php

namespace App\Http\Controllers\Web\Admin;

use App\Enums\FuelType;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Vehicle;
use App\Services\ReferenceDataService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReferenceController extends Controller
{
    public function __construct(private readonly ReferenceDataService $reference) {}

    public function index(Request $request)
    {
        $tab = $request->query('tab') === 'vehicles' ? 'vehicles' : 'categories';
        $make = $request->query('make');

        return view('admin.reference', [
            'tab' => $tab,
            'categories' => Category::withCount('parts')->orderBy('id')->get(),
            'vehicles' => Vehicle::withCount('parts')
                ->when($make, fn ($q) => $q->where('make', $make))
                ->orderBy('make')->orderBy('model')->orderByDesc('model_year')->orderBy('id')
                ->paginate(20)->withQueryString(),
            'makes' => Vehicle::query()->distinct()->orderBy('make')->pluck('make'),
            'fuels' => FuelType::cases(),
        ]);
    }

    public function storeCategory(Request $request)
    {
        return $this->saveCategory($request, null);
    }

    public function updateCategory(Request $request, Category $category)
    {
        return $this->saveCategory($request, $category);
    }

    public function destroyCategory(Request $request, Category $category)
    {
        $this->reference->deleteCategory($category, $request->user());

        return back()->with('status', __('panel.reference.category_deleted'));
    }

    public function storeVehicle(Request $request)
    {
        return $this->saveVehicle($request, null);
    }

    public function updateVehicle(Request $request, Vehicle $vehicle)
    {
        return $this->saveVehicle($request, $vehicle);
    }

    public function destroyVehicle(Request $request, Vehicle $vehicle)
    {
        $this->reference->deleteVehicle($vehicle, $request->user());

        return back()->with('status', __('panel.reference.vehicle_deleted'));
    }

    private function saveCategory(Request $request, ?Category $category)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->ignore($category?->id)],
        ], [], __('panel.attributes'));
        $this->reference->saveCategory($category, $data['name'], $request->user());

        return redirect()->route('admin.reference')->with('status', __('panel.reference.category_saved'));
    }

    private function saveVehicle(Request $request, ?Vehicle $vehicle)
    {
        $data = $request->validate([
            'make' => ['required', 'string', 'max:50'],
            'model' => ['required', 'string', 'max:50'],
            'model_year' => ['required', 'integer', 'min:1980', 'max:'.(now()->year + 1)],
            'engine' => ['required', 'string', 'max:30'],
            'trim' => ['required', 'string', 'max:30'],
            'fuel_type' => ['required', Rule::enum(FuelType::class)],
        ], [], __('panel.attributes'));
        $this->reference->saveVehicle($vehicle, $data, $request->user());

        return back()->with('status', __('panel.reference.vehicle_saved'));
    }
}
