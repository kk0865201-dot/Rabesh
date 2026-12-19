<?php

namespace App\Enums;

enum OrderStatus: string
{
    use HasLabel;

    case Pending = 'pending';
    case Accepted = 'accepted';
    case Prepared = 'prepared';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Returned = 'returned';

    /** The order lifecycle. Anything not listed here is refused. */
    public function canTransitionTo(self $next): bool
    {
        return in_array($next, match ($this) {
            self::Pending => [self::Accepted, self::Rejected, self::Cancelled],
            self::Accepted => [self::Prepared, self::Cancelled],
            self::Prepared => [self::OutForDelivery, self::Cancelled],
            self::OutForDelivery => [self::Delivered, self::Returned],
            default => [],
        }, true);
    }

    /** Statuses of orders that still need work. @return list<self> */
    public static function open(): array
    {
        return [self::Pending, self::Accepted, self::Prepared, self::OutForDelivery];
    }

    protected function translationKey(): string
    {
        return 'order_status';
    }
}
