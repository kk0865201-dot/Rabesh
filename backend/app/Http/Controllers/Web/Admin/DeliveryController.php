<?php

namespace App\Http\Controllers\Web\Admin;

use App\Enums\AccountStatus;
use App\Enums\DeliveryStatus;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\DeliveryDriver;
use App\Models\Order;
use App\Services\DeliveryService;
use Illuminate\Http\Request;

class DeliveryController extends Controller
{
    public function index(DeliveryService $deliveries)
    {
        $active = [DeliveryStatus::Assigned->value, DeliveryStatus::OutForDelivery->value, DeliveryStatus::FailedAttempt->value];
        $flags = $deliveries->flags();

        return view('admin.deliveries', [
            'queue' => Order::with(['merchant', 'customer', 'delivery.driver'])
                ->where('status', OrderStatus::Prepared->value)->oldest('updated_at')->get(),
            'drivers' => DeliveryDriver::where('status', AccountStatus::Active->value)
                ->withCount(['deliveries as open_count' => fn ($q) => $q->whereIn('status', $active)])
                ->orderBy('open_count')->orderBy('name')->get(),
            'onTheRoad' => Order::with(['customer', 'delivery.driver'])
                ->where('status', OrderStatus::OutForDelivery->value)->oldest('updated_at')->get(),
            'flags' => $flags,
            'flagged' => Order::with(['customer', 'delivery.driver'])->whereIn('id', $flags->pluck('order_id'))->get()->keyBy('id'),
        ]);
    }

    public function assign(Request $request, Order $order, DeliveryService $deliveries)
    {
        $data = $request->validate(['driver_id' => ['required', 'integer']], [], __('panel.attributes'));
        $deliveries->assign($order, DeliveryDriver::findOrFail($data['driver_id']), $request->user());

        return back()->with('status', __('panel.deliveries.assigned'));
    }
}
