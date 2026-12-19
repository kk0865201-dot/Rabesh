<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;

class Administrator extends User
{
    protected static function booted(): void
    {
        static::addGlobalScope('role', fn (Builder $query) => $query->where('users.role', Role::Admin->value));
        static::creating(fn (self $user) => $user->role = Role::Admin);
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class, 'user_id');
    }
}
