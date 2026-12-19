<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AuditLogger
{
    public function log(User $actor, string $action, Model $target): void
    {
        AuditLog::create([
            'user_id' => $actor->id,
            'action' => $action,
            'target_type' => class_basename($target instanceof User ? User::class : $target),
            'target_id' => $target->getKey(),
        ]);
    }
}
