<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Exceptions\ApiException;
use App\Models\Part;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\AccountService;
use App\Services\ListingService;
use App\Services\OrderService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Rules used by the web panels of Phase 3. */
class ServiceRulesTest extends TestCase
{
    use RefreshDatabase;

    private function assertRefused(string $code, callable $action): void
    {
        try {
            $action();
            $this->fail("Expected {$code}.");
        } catch (ApiException $e) {
            $this->assertSame($code, $e->errorCode);
        }
    }

    public function test_a_listing_needs_a_photo_and_a_vehicle(): void
    {
        Storage::fake('public');
        $listings = app(ListingService::class);
        $merchant = $this->makeUser(Role::Merchant);
        $data = [
            'category_id' => $this->category()->id, 'name' => 'Disc', 'description' => 'Used',
            'condition_grade' => 'good', 'price' => 25500, 'quantity' => 1,
        ];
        $photo = UploadedFile::fake()->image('p.png');
        $vehicles = [$this->vehicle()->id];

        $this->assertRefused('PHOTO_REQUIRED', fn () => $listings->create($merchant, $data, [], $vehicles));
        $this->assertRefused('VEHICLE_REQUIRED', fn () => $listings->create($merchant, $data, [$photo], []));
        $this->assertRefused('TOO_MANY_PHOTOS', fn () => $listings->create($merchant, $data, array_fill(0, 9, $photo), $vehicles));
        $this->assertRefused('INVALID_PHOTO',
            fn () => $listings->create($merchant, $data, [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')], $vehicles));
        $this->assertDatabaseCount('parts', 0);

        $part = $listings->create($merchant, $data, [$photo], $vehicles);
        $this->assertSame(25500, $part->refresh()->price);
        Storage::disk('public')->assertExists($part->photos->first()->file_path);
    }

    public function test_an_open_order_locks_the_part_and_the_merchant(): void
    {
        $merchant = $this->makeUser(Role::Merchant);
        $part = $this->makePart($merchant);
        $customer = $this->makeUser(Role::Customer);
        app(OrderService::class)->place($customer, [['part_id' => $part->id, 'quantity' => 1]], null, 'key');
        $accounts = app(AccountService::class);
        $admin = $this->makeUser(Role::Admin);

        $this->assertRefused('PART_IN_OPEN_ORDER', fn () => app(ListingService::class)->withdraw($part));
        $this->assertRefused('MERCHANT_HAS_OPEN_ORDERS', fn () => $accounts->suspend($merchant, $admin));
        $this->assertRefused('ACCOUNT_HAS_OPEN_ORDERS', fn () => $accounts->delete($customer));
    }

    public function test_seeding_twice_gives_the_same_data(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
        $counts = [User::count(), Vehicle::count(), Part::count()];
        $this->seed(DatabaseSeeder::class);

        $this->assertSame($counts, [User::count(), Vehicle::count(), Part::count()]);
        $this->assertSame(6, $counts[0]);
        $this->assertGreaterThanOrEqual(150, $counts[1]);
        $this->postJson('/api/v1/auth/login', ['phone' => '0910000001', 'password' => config('rabesh.demo_password')])
            ->assertOk();
    }
}
