<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Exceptions\ApiException;
use App\Models\Order;
use App\Services\DeliveryService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeliveryTest extends TestCase
{
    use RefreshDatabase;

    /** A prepared order with its people. */
    private function preparedOrder(): array
    {
        $merchant = $this->makeUser(Role::Merchant);
        $part = $this->makePart($merchant, ['quantity' => 2]);
        $customer = $this->makeUser(Role::Customer);
        $orders = app(OrderService::class);
        $orders->place($customer, [['part_id' => $part->id, 'quantity' => 1]], null, 'key');
        $order = $orders->accept(Order::sole(), $merchant);
        $order = $orders->markPrepared($order, $merchant);

        return [$order, $part, $customer, $this->makeUser(Role::Driver), $this->makeUser(Role::Admin)];
    }

    public function test_delivery_from_assignment_to_review(): void
    {
        [$order, , $customer, $driver, $admin] = $this->preparedOrder();
        $delivery = app(DeliveryService::class)->assign($order, $driver, $admin);
        $task = "/api/v1/driver/deliveries/{$delivery->id}";

        $this->actingWith($driver)->getJson('/api/v1/driver/deliveries')
            ->assertOk()->assertJsonPath('data.0.cash_due', $order->total)
            ->assertJsonPath('data.0.dropoff.phone', $customer->phone);
        $this->actingWith($this->makeUser(Role::Driver))->postJson("{$task}/collect")->assertForbidden();
        $this->actingWith($driver)->postJson("{$task}/deliver", ['cash_collected' => $order->total])
            ->assertUnprocessable()->assertJsonPath('code', 'INVALID_STATUS_CHANGE');

        $this->actingWith($customer)->postJson("/api/v1/orders/{$order->id}/review", ['rating' => 5])
            ->assertUnprocessable()->assertJsonPath('code', 'ORDER_NOT_DELIVERED');
        $this->actingWith($driver)->postJson("{$task}/collect")->assertOk();
        $this->actingWith($customer)->postJson("/api/v1/orders/{$order->id}/cancel")->assertUnprocessable();
        $this->actingWith($driver)->postJson("{$task}/deliver", ['cash_collected' => $order->total])
            ->assertOk()->assertJsonPath('data.status.value', 'delivered');

        $this->actingWith($customer)->postJson("/api/v1/orders/{$order->id}/review", ['rating' => 4, 'comment' => 'Good'])
            ->assertCreated()->assertJsonPath('data.review.rating', 4);
        $this->actingWith($customer)->postJson("/api/v1/orders/{$order->id}/review", ['rating' => 1])
            ->assertUnprocessable()->assertJsonPath('code', 'ALREADY_REVIEWED');
        $this->assertSame(4.0, $order->merchant->refresh()->rating);
        $this->assertCount(0, app(DeliveryService::class)->flags());
    }

    public function test_cash_differences_and_repeated_failures_are_flagged(): void
    {
        [$order, , , $driver, $admin] = $this->preparedOrder();
        $service = app(DeliveryService::class);
        $delivery = $service->collect($service->assign($order, $driver, $admin));

        $service->failAttempt($delivery, 'Nobody home');
        $this->assertCount(0, $service->flags());
        $service->failAttempt($delivery->refresh(), 'Phone off');
        $this->assertSame(['repeated_failed_attempts'], $service->flags()->first()['reasons']);

        $service->deliver($delivery->refresh(), $order->total - 5000);
        $this->assertSame(['cash_difference', 'repeated_failed_attempts'], $service->flags()->first()['reasons']);
    }

    public function test_returning_an_order_restores_the_stock(): void
    {
        [$order, $part, , $driver, $admin] = $this->preparedOrder();
        $service = app(DeliveryService::class);
        $delivery = $service->collect($service->assign($order, $driver, $admin));
        $this->assertSame(1, $part->refresh()->quantity);

        $this->actingWith($driver)->postJson("/api/v1/driver/deliveries/{$delivery->id}/return", ['reason' => 'Refused'])
            ->assertOk();

        $this->assertSame(2, $part->refresh()->quantity);
        $this->assertSame('returned', $order->refresh()->status->value);
    }

    public function test_only_prepared_orders_go_to_available_drivers(): void
    {
        [$order, , , $driver, $admin] = $this->preparedOrder();
        $service = app(DeliveryService::class);

        $this->actingWith($driver)->putJson('/api/v1/driver/availability', ['is_available' => false])->assertOk();
        try {
            $service->assign($order, $driver->refresh(), $admin);
            $this->fail('An unavailable driver was assigned.');
        } catch (ApiException $e) {
            $this->assertSame('DRIVER_UNAVAILABLE', $e->errorCode);
        }

        $second = $this->makeUser(Role::Driver);
        $service->collect($service->assign($order, $second, $admin));
        $this->expectException(ApiException::class);
        $service->assign($order->refresh(), $this->makeUser(Role::Driver), $admin);
    }
}
