<?php

namespace Tests\Unit;

use App\Casts\Money;
use App\Enums\OrderStatus;
use PHPUnit\Framework\TestCase;

class DomainRulesTest extends TestCase
{
    public function test_only_the_steps_of_the_order_lifecycle_are_allowed(): void
    {
        $allowed = [
            'pending' => ['accepted', 'rejected', 'cancelled'],
            'accepted' => ['prepared', 'cancelled'],
            'prepared' => ['out_for_delivery', 'cancelled'],
            'out_for_delivery' => ['delivered', 'returned'],
        ];
        foreach (OrderStatus::cases() as $from) {
            foreach (OrderStatus::cases() as $to) {
                $this->assertSame(in_array($to->value, $allowed[$from->value] ?? [], true), $from->canTransitionTo($to),
                    "{$from->value} -> {$to->value}");
            }
        }
    }

    public function test_money_is_stored_in_dinars_and_handled_in_dirhams(): void
    {
        $this->assertSame('40.500', Money::toDinars(40500));
        $this->assertSame('0.001', Money::toDinars(1));
        $this->assertSame(40500, Money::toDirhams('40.500'));
        // 0.1 + 0.2 style rounding must not lose a dirham.
        $this->assertSame(1005, Money::toDirhams('1.005'));
    }
}
