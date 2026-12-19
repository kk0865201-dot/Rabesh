<?php

namespace App\Enums;

enum AccountStatus: string
{
    use HasLabel;

    case Active = 'active';
    case Pending = 'pending';
    case Suspended = 'suspended';

    protected function translationKey(): string
    {
        return 'account_status';
    }
}
