<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\OrderStatus;
use App\Enums\PartStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Consultation;
use App\Models\Order;
use App\Models\Part;
use App\Models\Review;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WebPanelTest extends TestCase
{
    use RefreshDatabase;

    private function order(User $merchant, ?Part $part = null): Order
    {
        $customer = $this->makeUser(Role::Customer);
        $part ??= $this->makePart($merchant);

        return app(OrderService::class)
            ->place($customer, [['part_id' => $part->id, 'quantity' => 1]], 'Test street', uniqid())['orders']->first();
    }

    /** A page as a signed-in user; the guard is reset between users. */
    private function as(User $user): static
    {
        $this->app['auth']->forgetGuards();

        return $this->actingAs($user);
    }

    public static function languages(): array
    {
        return ['Arabic' => ['ar', 'rtl'], 'English' => ['en', 'ltr']];
    }

    #[DataProvider('languages')]
    public function test_every_page_opens_in_both_languages_without_untranslated_text(string $locale, string $dir): void
    {
        $merchant = $this->makeUser(Role::Merchant, ['locale' => $locale]);
        $admin = $this->makeUser(Role::Admin, ['locale' => $locale]);
        $part = $this->makePart($merchant);
        $order = $this->order($merchant, $part);
        $customer = User::find($order->customer_id);
        $driver = $this->makeUser(Role::Driver);
        Review::create(['order_id' => $order->id, 'customer_id' => $customer->id, 'rating' => 4, 'comment' => 'ok']);
        $chat = Consultation::create(['customer_id' => $customer->id, 'merchant_id' => $merchant->id, 'part_id' => $part->id]);
        $chat->messages()->create(['sender_id' => $customer->id, 'body' => 'مرحبا']);
        $free = $this->makePart($merchant, ['name' => 'Mirror']);

        $check = function (string $url) use ($locale, $dir) {
            $page = $this->withSession(['locale' => $locale])->get($url)->assertOk();
            $page->assertSee("lang=\"{$locale}\" dir=\"{$dir}\"", false);
            // A missing translation shows its key.
            $this->assertDoesNotMatchRegularExpression('/\b(panel|errors|enums|legal|cities|validation)\.[a-z_]+/', strip_tags($page->getContent()), $url);
        };

        foreach (['/login', '/register', '/forgot-password', '/terms', '/privacy'] as $url) {
            $check($url);
        }

        $this->as($merchant);
        foreach (['/merchant', '/merchant/inventory', '/merchant/inventory?sort=price&dir=asc&q=Brake', '/merchant/parts/create',
            "/merchant/parts/{$free->id}/edit", '/merchant/orders', '/merchant/orders?status=pending', '/merchant/consultations',
            "/merchant/consultations/{$chat->id}", '/merchant/profile'] as $url) {
            $check($url);
        }

        app(OrderService::class)->accept($order, $merchant);
        app(OrderService::class)->markPrepared($order->refresh(), $merchant);
        AuditLog::create(['user_id' => $driver->id, 'action' => 'delivery.failed_attempt', 'target_type' => 'Order', 'target_id' => $order->id]);

        $this->as($admin);
        foreach (['/admin', '/admin/users', '/admin/users?role=merchant&status=active&q=Store', '/admin/moderation',
            '/admin/moderation?tab=reviews', '/admin/deliveries', '/admin/reference', '/admin/reference?tab=vehicles', '/admin/audit'] as $url) {
            $check($url);
        }
    }

    public function test_login_sends_each_role_to_its_panel_and_refuses_the_others(): void
    {
        $merchant = $this->makeUser(Role::Merchant);
        $customer = $this->makeUser(Role::Customer);
        $pending = $this->makeUser(Role::Merchant, ['status' => AccountStatus::Pending]);

        $this->post('/login', ['phone' => $customer->phone, 'password' => self::PASSWORD])->assertSessionHas('error', __('errors.WRONG_ROLE_WEB'));
        $this->post('/login', ['phone' => $pending->phone, 'password' => self::PASSWORD])->assertSessionHas('error', __('errors.ACCOUNT_PENDING'));
        $this->post('/login', ['phone' => $merchant->phone, 'password' => 'wrong'])->assertSessionHas('error');
        $this->assertGuest();

        $this->post('/login', ['phone' => $merchant->phone, 'password' => self::PASSWORD])->assertRedirect('/');
        $this->assertAuthenticatedAs($merchant);
        $this->get('/')->assertRedirect(route('merchant.dashboard'));
        $this->get('/admin')->assertForbidden();
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/merchant')->assertRedirect(route('login'));
        $this->get('/admin/audit')->assertRedirect(route('login'));
    }

    public function test_the_chosen_language_is_saved_on_the_account(): void
    {
        $merchant = $this->makeUser(Role::Merchant);
        $this->post('/language/en');
        $this->post('/login', ['phone' => $merchant->phone, 'password' => self::PASSWORD]);

        $this->assertSame('en', $merchant->refresh()->locale);
    }

    public function test_a_new_store_waits_for_verification_and_the_terms_are_recorded(): void
    {
        $form = [
            'name' => 'Ali', 'phone' => '0941112233', 'password' => 'abcd1234', 'password_confirmation' => 'abcd1234',
            'city' => 'tripoli', 'store_name' => 'Ali Parts', 'commercial_reg_no' => 'CR-9', 'delivery_address' => 'Street 2',
        ];
        $this->post('/register', $form)->assertSessionHasErrors('terms');
        $this->post('/register', [...$form, 'terms' => '1'])->assertRedirect(route('login'));

        $user = User::where('phone', '0941112233')->firstOrFail();
        $this->assertSame(AccountStatus::Pending, $user->status);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'action' => 'terms.accepted']);
    }

    public function test_a_merchant_publishes_a_part_with_two_photos_and_two_vehicles(): void
    {
        Storage::fake('public');
        $merchant = $this->makeUser(Role::Merchant);
        $form = [
            'name' => 'Headlight', 'category_id' => $this->category()->id, 'description' => 'Left side', 'condition_grade' => 'good',
            'price' => '125.500', 'quantity' => 2, 'vehicles' => [$this->vehicle()->id, $this->vehicle(['model_year' => 2016])->id],
        ];

        $this->as($merchant)->post('/merchant/parts', $form)->assertSessionHas('error', __('errors.PHOTO_REQUIRED'));
        $this->post('/merchant/parts', [...$form, 'photos' => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')]])->assertSessionHasErrors('photos.0');
        $this->post('/merchant/parts', [...$form, 'photos' => [UploadedFile::fake()->image('big.jpg')->size(6000)]])->assertSessionHasErrors('photos.0');
        $this->post('/merchant/parts', [...$form, 'photos' => [UploadedFile::fake()->image('1.jpg'), UploadedFile::fake()->image('2.png')]])
            ->assertRedirect(route('merchant.inventory'));

        $part = Part::firstOrFail();
        $this->assertSame(125500, $part->price);
        $this->assertCount(2, $part->vehicles);
        $this->assertCount(2, $part->photos);
        $part->photos->each(fn ($photo) => Storage::disk('public')->assertExists($photo->file_path));

        // The last photo cannot be removed; one of two can, and its file goes with it.
        [$first, $second] = $part->photos->all();
        $this->put("/merchant/parts/{$part->id}", [...$form, 'remove_photos' => [$first->id, $second->id]])
            ->assertSessionHas('error', __('errors.PHOTO_REQUIRED'));
        $this->put("/merchant/parts/{$part->id}", [...$form, 'remove_photos' => [$first->id]])->assertRedirect(route('merchant.inventory'));
        $this->assertCount(1, $part->photos()->get());
        Storage::disk('public')->assertMissing($first->file_path);
    }

    public function test_a_part_in_an_open_order_or_of_another_store_cannot_be_changed(): void
    {
        $merchant = $this->makeUser(Role::Merchant);
        $other = $this->makeUser(Role::Merchant);
        $part = $this->makePart($merchant);
        $this->order($merchant, $part);

        $this->as($merchant)->post("/merchant/parts/{$part->id}/withdraw")->assertSessionHas('error', __('errors.PART_IN_OPEN_ORDER'));
        $this->as($other)->post("/merchant/parts/{$part->id}/withdraw")->assertForbidden();
        $this->assertSame(PartStatus::Published, $part->refresh()->status);
    }

    public function test_the_merchant_accepts_prepares_and_rejects_orders(): void
    {
        $merchant = $this->makeUser(Role::Merchant);
        $part = $this->makePart($merchant);
        $first = $this->order($merchant, $part);
        $second = $this->order($merchant, $part);
        $this->assertSame(1, $part->refresh()->quantity);

        $this->as($merchant);
        $this->post("/merchant/orders/{$first->id}/accept");
        $this->post("/merchant/orders/{$first->id}/prepare");
        $this->post("/merchant/orders/{$second->id}/reject")->assertSessionHasErrors('reason');
        $this->post("/merchant/orders/{$second->id}/reject", ['reason' => 'Damaged']);

        $this->assertSame(OrderStatus::Prepared, $first->refresh()->status);
        $this->assertSame(OrderStatus::Rejected, $second->refresh()->status);
        $this->assertSame(2, $part->refresh()->quantity);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.rejected', 'target_id' => $second->id]);
    }

    public function test_the_admin_approves_rejects_and_suspends_accounts(): void
    {
        $admin = $this->makeUser(Role::Admin);
        $waiting = $this->makeUser(Role::Merchant, ['status' => AccountStatus::Pending]);
        $refused = $this->makeUser(Role::Merchant, ['status' => AccountStatus::Pending]);
        $busy = $this->makeUser(Role::Merchant);
        $this->order($busy);
        $customer = $this->makeUser(Role::Customer);
        $customer->createToken('app');

        $this->as($admin);
        $this->post("/admin/users/{$waiting->id}/approve");
        $this->post("/admin/users/{$refused->id}/reject")->assertSessionHasErrors('reason');
        $this->post("/admin/users/{$refused->id}/reject", ['reason' => 'No licence']);
        $this->post("/admin/users/{$busy->id}/suspend", ['reason' => 'x'])->assertSessionHas('error', __('errors.MERCHANT_HAS_OPEN_ORDERS'));
        $this->post("/admin/users/{$admin->id}/suspend", ['reason' => 'x'])->assertSessionHas('error', __('errors.CANNOT_SUSPEND_ADMIN'));
        $this->post("/admin/users/{$customer->id}/suspend", ['reason' => 'Abuse']);

        $this->assertSame(AccountStatus::Active, $waiting->refresh()->status);
        $this->assertSame(AccountStatus::Suspended, $refused->refresh()->status);
        $this->assertSame(AccountStatus::Active, $busy->refresh()->status);
        $this->assertSame(AccountStatus::Suspended, $customer->refresh()->status);
        $this->assertSame(0, $customer->tokens()->count());
    }

    public function test_a_suspended_merchant_is_logged_out_of_the_panel(): void
    {
        $merchant = $this->makeUser(Role::Merchant);
        $this->as($merchant)->get('/merchant')->assertOk();
        $merchant->update(['status' => AccountStatus::Suspended]);

        $this->get('/merchant')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_the_admin_moderates_listings_and_reviews(): void
    {
        $admin = $this->makeUser(Role::Admin);
        $merchant = $this->makeUser(Role::Merchant);
        $part = $this->makePart($merchant);
        $order = $this->order($merchant, $this->makePart($merchant));
        $review = Review::create(['order_id' => $order->id, 'customer_id' => $order->customer_id, 'rating' => 1, 'comment' => 'rude']);

        $this->as($admin);
        $this->post("/admin/listings/{$part->id}/suspend", ['reason' => 'Wrong photos']);
        $this->post("/admin/reviews/{$review->id}/hide", ['reason' => 'Abusive']);
        $this->assertSame(PartStatus::Suspended, $part->refresh()->status);
        $this->assertTrue($review->refresh()->is_hidden);

        // The merchant cannot bring it back.
        $this->as($merchant)->post("/merchant/parts/{$part->id}/withdraw")->assertSessionHas('error', __('errors.LISTING_SUSPENDED'));
        $this->as($admin)->post("/admin/listings/{$part->id}/reinstate");
        $this->assertSame(PartStatus::Published, $part->refresh()->status);
    }

    public function test_the_admin_assigns_a_prepared_order_to_a_driver(): void
    {
        $admin = $this->makeUser(Role::Admin);
        $merchant = $this->makeUser(Role::Merchant);
        $driver = $this->makeUser(Role::Driver);
        $order = $this->order($merchant);

        $this->as($admin)->post("/admin/deliveries/{$order->id}", ['driver_id' => $driver->id])
            ->assertSessionHas('error', __('errors.ORDER_NOT_ASSIGNABLE'));
        $order->update(['status' => OrderStatus::Prepared]);
        $this->post("/admin/deliveries/{$order->id}", ['driver_id' => $driver->id])->assertSessionHas('status');

        $this->assertDatabaseHas('deliveries', ['order_id' => $order->id, 'driver_id' => $driver->id, 'assigned_by' => $admin->id]);
    }

    public function test_reference_data_in_use_is_protected(): void
    {
        $admin = $this->makeUser(Role::Admin);
        $part = $this->makePart($this->makeUser(Role::Merchant));
        $used = $part->vehicles()->first();
        $new = ['make' => 'Kia', 'model' => 'Rio', 'model_year' => 2018, 'engine' => '1.4', 'trim' => 'LX', 'fuel_type' => 'petrol'];

        $this->as($admin);
        $this->delete("/admin/categories/{$part->category_id}")->assertSessionHas('error', __('errors.CATEGORY_IN_USE'));
        $this->delete("/admin/vehicles/{$used->id}")->assertSessionHas('error', __('errors.VEHICLE_IN_USE'));
        $this->post('/admin/categories', ['name' => 'Extras']);
        $this->post('/admin/vehicles', $new);
        $this->post('/admin/vehicles', $new)->assertSessionHas('error', __('errors.VEHICLE_EXISTS'));
        $this->delete('/admin/categories/'.Category::where('name', 'Extras')->value('id'));
        $this->delete('/admin/vehicles/'.Vehicle::where('make', 'Kia')->value('id'))->assertSessionHas('status');

        $this->assertDatabaseMissing('categories', ['name' => 'Extras']);
        $this->assertDatabaseMissing('vehicles', ['make' => 'Kia']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'vehicle.deleted', 'user_id' => $admin->id]);
    }
}
