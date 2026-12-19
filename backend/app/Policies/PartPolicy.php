<?php

namespace App\Policies;

use App\Models\Part;
use App\Models\User;

class PartPolicy
{
    public function update(User $user, Part $part): bool
    {
        return $user->id === $part->merchant_id;
    }
}
