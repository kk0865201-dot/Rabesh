<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_mixed_cart_makes_one_order_per_merchant_and_only_once(): void
    {
        $first = $this->makePart($this->makeUser(Role::Merchant), ['price' => 100000, 'quantity' => 3]);
        $second = $this->makePart($this->makeUser(Role::Merchant), ['price' => 40500, 'quantity' => 1]);
        $customer = $this->makeUser(Role::Customer);
        $cart = ['items' => [['part_id' => $first->id, 'quantity' => 2], ['part_id' => $second->id, 'quantity' => 1]]];
        $fee = config('rabesh.cities.tripoli');

        $this->actingWith($customer)->postJson('/api/v1/orders/quote', $cart)
            ->assertOk()->assertJsonCount(2, 'data.groups')
            ->assertJsonPath('data.grand_total', 200000 + 40500 + 2 * $fee);

        $this->actingWith($customer)->postJson('/api/v1/orders', $cart, ['Idempotency-Key' => 'abc'])
            ->assertCreated()->assertJsonCount(2, 'data')->assertJsonPath('data.0.total', 200000 + $fee);
        $this->actingWith($customer)->postJson('/api/v1/orders', $cart, ['Idempotency-Key' => 'abc'])
            ->assertOk()->assertJsonCount(2, 'data');

        $this->assertDatabaseCount('orders', 2);
        $this->assertSame([1, 0], [$first->refresh()->quantity, $second->refresh()->quantity]);
        $this->assertDatabaseHas('orders', ['total' => number_format((40500 + $fee) / 1000, 3, '.', '')]);
    }

    public function test_an_order_needs_a_key_and_enough_stock(): void
    {
        $part = $this->makePart($this->makeUser(Role::Merchant), ['quantity' => 1]);
        $customer = $this->makeUser(Role::Customer);
        $cart = ['items' => [['part_id' => $part->id, 'quantity' => 2]]];

        $this->actingWith($customer)->postJson('/api/v1/orders', $cart)
            ->assertUnprocessable()->assertJsonPath('code', 'IDEMPOTENCY_KEY_REQUIRED');
        $this->actingWith($customer)->postJson('/api/v1/orders', $cart, ['Idempotency-Key' => 'k1'])
            ->assertUnprocessable()->assertJsonPath('code', 'OUT_OF_STOCK')
            ->assertJsonPath('details.0', ['part_id' => $part->id, 'requested' => 2, 'available' => 1]);
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(1, $part->refresh()->quantity);
    }

    private function placeOrder(): array
    {
        $merchant = $this->makeUser(Role::Merchant);
        $part = $this->makePart($merchant, ['quantity' => 3]);
        $customer = $this->makeUser(Role::Customer);
        app(OrderService::class)->place($customer, [['part_id' => $part->id, 'quantity' => 2]], null, 'key');

        return [Order::sole(), $part, $customer, $merchant];
    }

    public function test_cancelling_restores_the_stock_and_keeps_a_history(): void
    {
        [$order, $part, $customer] = $this->placeOrder();

        $this->actingWith($this->makeUser(Role::Customer))->postJson("/api/v1/orders/{$order->id}/cancel")->assertForbidden();
        $this->actingWith($customer)->postJson("/api/v1/orders/{$order->id}/cancel")
            ->assertOk()->assertJsonPath('data.status.value', 'cancelled');
        $this->assertSame(3, $part->refresh()->quantity);

        $this->actingWith($customer)->getJson("/api/v1/orders/{$order->id}")
            ->assertJsonPath('data.history.*.status', ['pending', 'cancelled']);
        $this->actingWith($customer)->postJson("/api/v1/orders/{$order->id}/cancel")
            ->assertUnprocessable()->assertJsonPath('code', 'INVALID_STATUS_CHANGE');
        $this->assertSame(3, $part->refresh()->quantity);
    }

    public function test_rejecting_restores_the_stock(): void
    {
        [$order, $part, , $merchant] = $this->placeOrder();

        app(OrderService::class)->reject($order, $merchant, 'Sold in the shop');

        $this->assertSame(OrderStatus::Rejected, $order->refresh()->status);
        $this->assertSame('Sold in the shop', $order->reject_reason);
        $this->assertSame(3, $part->refresh()->quantity);
    }

    public function test_only_the_steps_of_the_lifecycle_are_allowed(): void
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
}
