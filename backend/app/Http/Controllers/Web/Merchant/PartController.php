<?php

namespace App\Http\Controllers\Web\Merchant;

use App\Enums\ConditionGrade;
use App\Enums\OrderStatus;
use App\Enums\PartStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Part;
use App\Models\Vehicle;
use App\Services\ListingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PartController extends Controller
{
    private const SORTS = ['name', 'price', 'quantity', 'created_at'];

    public function index(Request $request)
    {
        $sort = in_array($request->query('sort'), self::SORTS, true) ? $request->query('sort') : 'created_at';
        $dir = $request->query('dir') === 'asc' ? 'asc' : 'desc';
        $open = array_map(fn (OrderStatus $s) => $s->value, OrderStatus::open());

        $parts = $request->user()->parts()->with(['category', 'photos'])
            ->withExists(['orderItems as in_open_order' => fn ($q) => $q->whereHas('order', fn ($o) => $o->whereIn('status', $open))])
            ->when($request->query('q'), fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$term}%")->orWhere('oem_number', 'like', "%{$term}%")))
            ->when($request->query('category'), fn ($q, $id) => $q->where('category_id', $id))
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->orderBy($sort, $dir)->orderBy('id', $dir)
            ->paginate(20)->withQueryString();

        return view('merchant.inventory', [
            'parts' => $parts, 'sort' => $sort, 'dir' => $dir,
            'categories' => Category::orderBy('name')->get(),
            'statuses' => PartStatus::cases(),
        ]);
    }

    public function create()
    {
        return $this->form(new Part);
    }

    public function edit(Part $part)
    {
        Gate::authorize('update', $part);
        abort_unless($part->status === PartStatus::Published, 403);

        return $this->form($part->load(['photos', 'vehicles']));
    }

    public function store(Request $request, ListingService $listings)
    {
        [$data, $vehicles] = $this->validated($request);
        $listings->create($request->user(), $data, $request->file('photos', []), $vehicles);

        return redirect()->route('merchant.inventory')->with('status', __('panel.inventory.created'));
    }

    public function update(Request $request, Part $part, ListingService $listings)
    {
        Gate::authorize('update', $part);
        [$data, $vehicles] = $this->validated($request);
        $listings->update($part, $data, $vehicles, $request->file('photos', []),
            array_map('intval', $request->input('remove_photos', [])));

        return redirect()->route('merchant.inventory')->with('status', __('panel.inventory.updated'));
    }

    public function withdraw(Part $part, ListingService $listings)
    {
        Gate::authorize('update', $part);
        $listings->withdraw($part);

        return back()->with('status', __('panel.inventory.withdrawn'));
    }

    private function form(Part $part)
    {
        return view('merchant.part-form', [
            'part' => $part,
            'categories' => Category::orderBy('name')->get(),
            'conditions' => ConditionGrade::cases(),
            'vehicles' => Vehicle::orderBy('make')->orderBy('model')->orderByDesc('model_year')->get()
                ->map(fn (Vehicle $v) => [
                    'id' => $v->id, 'make' => $v->make, 'model' => $v->model, 'year' => (string) $v->model_year,
                    'engine' => $v->engine, 'trim' => $v->trim,
                    'fuel' => $v->fuel_type->value, 'fuelLabel' => $v->fuel_type->label(),
                ])->values(),
            'selected' => array_map('intval', (array) old('vehicles', $part->exists ? $part->vehicles->modelKeys() : [])),
        ]);
    }

    /** @return array{0: array<string, mixed>, 1: list<int>} */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'oem_number' => ['nullable', 'string', 'max:60'],
            'category_id' => ['required', 'exists:categories,id'],
            'description' => ['required', 'string', 'max:2000'],
            'condition_grade' => ['required', Rule::enum(ConditionGrade::class)],
            'price' => ['required', 'numeric', 'decimal:0,3', 'min:0.001', 'max:999999'],
            'quantity' => ['required', 'integer', 'min:0', 'max:9999'],
            'photos' => ['array', 'max:'.config('rabesh.max_photos_per_part')],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png', 'max:'.config('rabesh.max_photo_kb')],
            'remove_photos' => ['array'],
            'vehicles' => ['required', 'array', 'min:1'],
            'vehicles.*' => ['integer', 'distinct', 'exists:vehicles,id'],
        ], [], __('panel.attributes'));

        $vehicles = array_map('intval', $data['vehicles']);
        unset($data['vehicles'], $data['photos'], $data['remove_photos']);
        // The form takes dinars; the code works in dirhams.
        $data['price'] = (int) round(((float) $data['price']) * 1000);

        return [$data, $vehicles];
    }
}
