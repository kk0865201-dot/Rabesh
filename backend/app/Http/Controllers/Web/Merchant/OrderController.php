<?php

namespace App\Http\Controllers\Web\Merchant;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orders) {}

    public function index(Request $request)
    {
        $status = OrderStatus::tryFrom((string) $request->query('status'));

        return view('merchant.orders', [
            'status' => $status,
            'statuses' => OrderStatus::cases(),
            'orders' => $request->user()->orders()
                ->with(['customer', 'items.part', 'delivery.driver'])
                ->when($status, fn ($q) => $q->where('status', $status->value))
                ->latest()->latest('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function accept(Request $request, Order $order)
    {
        Gate::authorize('process', $order);
        $this->orders->accept($order, $request->user());

        return back()->with('status', __('panel.orders.accepted'));
    }

    public function reject(Request $request, Order $order)
    {
        Gate::authorize('process', $order);
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']], [], __('panel.attributes'));
        $this->orders->reject($order, $request->user(), $data['reason']);

        return back()->with('status', __('panel.orders.rejected'));
    }

    public function prepare(Request $request, Order $order)
    {
        Gate::authorize('process', $order);
        $this->orders->markPrepared($order, $request->user());

        return back()->with('status', __('panel.orders.prepared'));
    }
}
