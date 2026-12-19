<?php

namespace App\Http\Controllers\Web\Admin;

use App\Enums\AccountStatus;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Merchant;
use App\Models\Order;
use App\Services\DeliveryService;
use App\Support\LocalTime;

class DashboardController extends Controller
{
    public function __invoke(DeliveryService $deliveries)
    {
        $perStatus = Order::query()->toBase()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $statuses = collect(OrderStatus::cases());

        return view('admin.dashboard', [
            'cards' => [
                'pending_merchants' => [Merchant::where('status', AccountStatus::Pending->value)->count(), route('admin.users', ['role' => 'merchant', 'status' => 'pending'])],
                'unassigned' => [Order::where('status', OrderStatus::Prepared->value)->doesntHave('delivery')->count(), route('admin.deliveries')],
                'flagged' => [$deliveries->flags()->count(), route('admin.deliveries').'#flags'],
                'orders_today' => [Order::where('created_at', '>=', LocalTime::startOfToday())->count(), null],
            ],
            'chart' => [
                'labels' => $statuses->map(fn (OrderStatus $s) => $s->label())->all(),
                'values' => $statuses->map(fn (OrderStatus $s) => (int) ($perStatus[$s->value] ?? 0))->all(),
                'label' => __('panel.dashboard.orders'),
            ],
        ]);
    }
}
