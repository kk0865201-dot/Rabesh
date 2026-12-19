<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return in_array($user->id, [$order->customer_id, $order->merchant_id], true);
    }

    public function cancel(User $user, Order $order): bool
    {
        return $user->id === $order->customer_id;
    }

    public function review(User $user, Order $order): bool
    {
        return $user->id === $order->customer_id;
    }

    /** Accept, reject and prepare. */
    public function process(User $user, Order $order): bool
    {
        return $user->id === $order->merchant_id;
    }
}
