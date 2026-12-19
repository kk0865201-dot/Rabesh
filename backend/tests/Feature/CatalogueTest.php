<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\PartStatus;
use App\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogueTest extends TestCase
{
    use RefreshDatabase;

    private const COROLLA = 'make=Toyota&model=Corolla&year=2015&engine=1.6&trim=XLi&fuel_type=petrol';

    public function test_the_linked_lists_narrow_with_each_choice(): void
    {
        $this->vehicle();
        $this->vehicle(['model' => 'Camry', 'engine' => '2.5']);
        $this->vehicle(['make' => 'Kia', 'model' => 'Rio']);
        $customer = $this->makeUser(Role::Customer);

        $this->actingWith($customer)->getJson('/api/v1/vehicles/options?level=make')
            ->assertOk()->assertJsonPath('data.*.value', ['Kia', 'Toyota']);
        $this->actingWith($customer)->getJson('/api/v1/vehicles/options?level=model&make=Toyota')
            ->assertJsonPath('data.*.value', ['Camry', 'Corolla']);
    }

    public function test_vehicle_search_returns_only_compatible_parts_best_merchant_first(): void
    {
        $good = $this->makeUser(Role::Merchant, ['rating' => 4.8]);
        $average = $this->makeUser(Role::Merchant, ['rating' => 3.0]);
        $suspended = $this->makeUser(Role::Merchant, ['status' => AccountStatus::Suspended]);
        $cheap = $this->makePart($average, ['price' => 50000]);
        $dear = $this->makePart($good, ['price' => 90000]);
        $cheaper = $this->makePart($good, ['price' => 70000]);
        $this->makePart($good, ['quantity' => 0]);
        $this->makePart($good, ['status' => PartStatus::Withdrawn]);
        $this->makePart($good, ['category_id' => $this->category('المحرك')->id]);
        $this->makePart($good, [], $this->vehicle(['model_year' => 2018]));
        $this->makePart($suspended);

        $this->actingWith($this->makeUser(Role::Customer))
            ->getJson('/api/v1/parts/by-vehicle?'.self::COROLLA.'&category_id='.$this->category()->id)
            ->assertOk()->assertJsonPath('data.*.id', [$cheaper->id, $dear->id, $cheap->id]);
    }

    public function test_an_unlisted_vehicle_and_an_empty_result_have_their_own_codes(): void
    {
        $this->vehicle();
        $customer = $this->makeUser(Role::Customer);
        $query = '&category_id='.$this->category()->id;

        $this->actingWith($customer)->getJson('/api/v1/parts/by-vehicle?'.str_replace('2015', '1999', self::COROLLA).$query)
            ->assertNotFound()->assertJsonPath('code', 'VEHICLE_NOT_LISTED');
        $this->actingWith($customer)->getJson('/api/v1/parts/by-vehicle?'.self::COROLLA.$query)
            ->assertNotFound()->assertJsonPath('code', 'NO_COMPATIBLE_PARTS');
    }

    public function test_the_catalogue_filters_by_text_price_and_condition(): void
    {
        $merchant = $this->makeUser(Role::Merchant);
        $lamp = $this->makePart($merchant, ['name' => 'Head lamp', 'price' => 200000, 'condition_grade' => 'fair']);
        $this->makePart($merchant, ['name' => 'Brake disc', 'price' => 50000]);
        $customer = $this->makeUser(Role::Customer);

        foreach (['q=lamp', 'min_price=100000', 'condition=fair'] as $filter) {
            $this->actingWith($customer)->getJson("/api/v1/parts?{$filter}")->assertOk()->assertJsonPath('data.*.id', [$lamp->id]);
        }
        // A percent sign is searched for as text, not as a wildcard.
        $this->actingWith($customer)->getJson('/api/v1/parts?q=%25')->assertJsonCount(0, 'data');
    }

    public function test_a_withdrawn_part_is_hidden_but_marked_in_favourites(): void
    {
        $part = $this->makePart($this->makeUser(Role::Merchant));
        $customer = $this->makeUser(Role::Customer);
        $this->actingWith($customer)->postJson("/api/v1/favourites/{$part->id}")->assertNoContent();

        $part->update(['status' => PartStatus::Withdrawn]);

        $this->actingWith($customer)->getJson('/api/v1/favourites')->assertJsonPath('data.0.available', false);
        $this->actingWith($customer)->getJson("/api/v1/parts/{$part->id}")
            ->assertNotFound()->assertJsonPath('code', 'PART_UNAVAILABLE');
    }
}
