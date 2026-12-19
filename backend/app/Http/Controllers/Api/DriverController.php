<?php

namespace App\Http\Controllers\Api;

use App\Enums\DeliveryStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\DeliveryResource;
use App\Http\Resources\UserResource;
use App\Models\Delivery;
use App\Services\DeliveryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * @group Delivery driver
 */
class DriverController extends Controller
{
    private const RELATIONS = ['order.merchant', 'order.customer', 'order.items.part'];

    public function __construct(private readonly DeliveryService $deliveries) {}

    /**
     * My tasks
     *
     * Open tasks by default; history=1 lists finished ones.
     */
    public function deliveries(Request $request)
    {
        $request->validate(['history' => ['nullable', 'boolean']]);
        $finished = [DeliveryStatus::Delivered->value, DeliveryStatus::Returned->value];

        return DeliveryResource::collection($request->user()->deliveries()
            ->when($request->boolean('history'),
                fn ($q) => $q->whereIn('status', $finished),
                fn ($q) => $q->whereNotIn('status', $finished))
            ->with(self::RELATIONS)->latest('id')->paginate(20));
    }

    /**
     * Confirm collection from the store
     */
    public function collect(Delivery $delivery)
    {
        Gate::authorize('act', $delivery);

        return $this->respond($this->deliveries->collect($delivery));
    }

    /**
     * Confirm delivery and the cash collected (dirhams)
     */
    public function deliver(Request $request, Delivery $delivery)
    {
        Gate::authorize('act', $delivery);
        $data = $request->validate(['cash_collected' => ['required', 'integer', 'min:0', 'max:9999999999']]);

        return $this->respond($this->deliveries->deliver($delivery, (int) $data['cash_collected']));
    }

    /**
     * Record a failed delivery attempt
     */
    public function fail(Request $request, Delivery $delivery)
    {
        Gate::authorize('act', $delivery);
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        return $this->respond($this->deliveries->failAttempt($delivery, $data['reason']));
    }

    /**
     * Return the parts to the store
     */
    public function returnOrder(Request $request, Delivery $delivery)
    {
        Gate::authorize('act', $delivery);
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        return $this->respond($this->deliveries->returnOrder($delivery, $data['reason']));
    }

    /**
     * Set my availability
     */
    public function availability(Request $request)
    {
        $data = $request->validate(['is_available' => ['required', 'boolean']]);
        $request->user()->update(['is_available' => $request->boolean('is_available')]);

        return new UserResource($request->user());
    }

    private function respond(Delivery $delivery): DeliveryResource
    {
        return new DeliveryResource($delivery->load(self::RELATIONS));
    }
}
