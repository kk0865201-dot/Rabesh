<?php

namespace App\Policies;

use App\Models\Delivery;
use App\Models\User;

class DeliveryPolicy
{
    public function act(User $user, Delivery $delivery): bool
    {
        return $user->id === $delivery->driver_id;
    }
}
