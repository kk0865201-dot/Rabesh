<?php

namespace App\Enums;

enum DeliveryStatus: string
{
    use HasLabel;

    case Assigned = 'assigned';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case FailedAttempt = 'failed_attempt';
    case Returned = 'returned';

    protected function translationKey(): string
    {
        return 'delivery_status';
    }
}
