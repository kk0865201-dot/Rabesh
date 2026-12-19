<?php

namespace App\Policies;

use App\Models\Consultation;
use App\Models\User;

class ConsultationPolicy
{
    public function participate(User $user, Consultation $consultation): bool
    {
        return $consultation->involves($user);
    }
}
