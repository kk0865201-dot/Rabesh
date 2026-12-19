<?php

namespace Tests;

use App\Enums\AccountStatus;
use App\Enums\PartStatus;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Part;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected const PASSWORD = 'secret-pass-1';

    private int $sequence = 0;

    protected function setUp(): void
    {
        parent::setUp();
        // Pages are tested without the built front-end files.
        $this->withoutVite();
    }

    protected function makeUser(Role $role, array $attributes = []): User
    {
        $n = ++$this->sequence;

        return $role->modelClass()::create([
            'name' => "{$role->value} {$n}",
            'phone' => sprintf('092%07d', $n),
            'password' => self::PASSWORD,
            'city' => 'tripoli',
            'status' => AccountStatus::Active,
            'locale' => 'ar',
            'delivery_address' => 'Test street 1',
            'store_name' => $role === Role::Merchant ? "Store {$n}" : null,
            'commercial_reg_no' => $role === Role::Merchant ? "REG-{$n}" : null,
            'is_available' => $role === Role::Driver ? true : null,
            ...$attributes,
        ])->refresh();
    }

    protected function category(string $name = 'الفرامل'): Category
    {
        return Category::firstOrCreate(['name' => $name]);
    }

    protected function vehicle(array $attributes = []): Vehicle
    {
        return Vehicle::firstOrCreate([
            'make' => 'Toyota', 'model' => 'Corolla', 'model_year' => 2015,
            'engine' => '1.6', 'trim' => 'XLi', 'fuel_type' => 'petrol', ...$attributes,
        ]);
    }

    protected function makePart(User $merchant, array $attributes = [], ?Vehicle $vehicle = null): Part
    {
        $part = Part::create([
            'merchant_id' => $merchant->id,
            'category_id' => $this->category()->id,
            'name' => 'Brake disc',
            'description' => 'Used brake disc',
            'condition_grade' => 'good',
            'price' => 100000,
            'quantity' => 3,
            'status' => PartStatus::Published,
            ...$attributes,
        ]);
        $part->vehicles()->attach(($vehicle ?? $this->vehicle())->id);

        return $part;
    }

    /** Sends the following request as this user, with a real token. */
    protected function actingWith(User $user): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('test')->plainTextToken);
    }
}
