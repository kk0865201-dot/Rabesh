<?php

namespace App\Http\Controllers\Web\Merchant;

use App\Enums\OrderStatus;
use App\Enums\PartStatus;
use App\Http\Controllers\Controller;
use App\Support\LocalTime;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $merchant = $request->user();
        $today = LocalTime::startOfToday();
        $from = $today->copy()->subDays(6);

        $perDay = $merchant->orders()->where('created_at', '>=', $from)->get(['created_at'])
            ->countBy(fn ($order) => LocalTime::of($order->created_at)->format('Y-m-d'));
        $days = collect(range(0, 6))->map(fn (int $i) => LocalTime::of($from)->addDays($i));

        return view('merchant.dashboard', [
            'cards' => [
                'pending_orders' => [$merchant->orders()->where('status', OrderStatus::Pending->value)->count(), route('merchant.orders', ['status' => 'pending'])],
                'orders_today' => [$merchant->orders()->where('created_at', '>=', $today)->count(), route('merchant.orders')],
                'active_listings' => [$merchant->parts()->where('status', PartStatus::Published->value)->count(), route('merchant.inventory')],
                'unread' => [$merchant->consultations()->whereHas('messages', fn ($q) => $q->where('is_read', false)->where('sender_id', '!=', $merchant->id))->count(), route('merchant.consultations')],
            ],
            'chart' => [
                'labels' => $days->map(fn ($d) => $d->locale(app()->getLocale())->isoFormat('dddd D/M'))->all(),
                'values' => $days->map(fn ($d) => $perDay[$d->format('Y-m-d')] ?? 0)->all(),
                'label' => __('panel.dashboard.orders'),
            ],
        ]);
    }
}
