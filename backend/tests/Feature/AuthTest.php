<?php

namespace Tests\Feature;

use App\Contracts\SmsGateway;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AccountService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function registration(array $overrides = []): array
    {
        return [
            'role' => 'customer', 'name' => 'Ali', 'phone' => '0911234567', 'password' => 'abcd1234',
            'city' => 'tripoli', 'terms' => true, ...$overrides,
        ];
    }

    public function test_a_customer_registers_logs_in_and_accepts_the_terms(): void
    {
        $this->postJson('/api/v1/auth/register', $this->registration())
            ->assertCreated()->assertJsonPath('data.status', 'active')->assertJsonStructure(['token']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'terms.accepted']);

        $this->postJson('/api/v1/auth/login', ['phone' => '0911234567', 'password' => 'abcd1234'])
            ->assertOk()->assertJsonPath('data.role', 'customer');
    }

    public function test_a_merchant_waits_for_approval(): void
    {
        $this->postJson('/api/v1/auth/register', $this->registration([
            'role' => 'merchant', 'store_name' => 'Parts', 'commercial_reg_no' => 'CR-1',
        ]))->assertCreated()->assertJsonPath('data.status', 'pending')->assertJsonPath('token', null);

        $this->postJson('/api/v1/auth/login', ['phone' => '0911234567', 'password' => 'abcd1234'])
            ->assertForbidden()->assertJsonPath('code', 'ACCOUNT_PENDING');
    }

    public function test_weak_passwords_foreign_numbers_and_administrators_are_refused(): void
    {
        $this->postJson('/api/v1/auth/register', $this->registration([
            'role' => 'admin', 'phone' => '0812345678', 'password' => 'abcdefgh', 'terms' => false,
        ]))->assertUnprocessable()->assertJsonPath('code', 'VALIDATION_FAILED')
            ->assertJsonValidationErrors(['role', 'phone', 'password', 'terms']);
    }

    public function test_a_wrong_password_and_an_unknown_number_give_the_same_answer(): void
    {
        $user = $this->makeUser(Role::Customer);

        foreach ([[$user->phone, 'wrong-pass-1'], ['0919999999', self::PASSWORD]] as [$phone, $password]) {
            $this->postJson('/api/v1/auth/login', compact('phone', 'password'))
                ->assertUnauthorized()->assertJsonPath('code', 'INVALID_CREDENTIALS');
        }
    }

    public function test_error_messages_follow_the_language_and_keep_the_code(): void
    {
        $body = ['phone' => '0919999999', 'password' => 'whatever-1'];

        $arabic = $this->postJson('/api/v1/auth/login', $body, ['Accept-Language' => 'ar']);
        $english = $this->postJson('/api/v1/auth/login', $body, ['Accept-Language' => 'en']);

        $this->assertSame($arabic->json('code'), $english->json('code'));
        $this->assertSame('رقم الهاتف أو كلمة المرور غير صحيحة.', $arabic->json('message'));
        $this->assertSame('The phone number or password is not correct.', $english->json('message'));
    }

    public function test_login_is_limited_to_five_tries_a_minute(): void
    {
        $body = ['phone' => '0919999999', 'password' => 'whatever-1'];
        foreach (range(1, 5) as $i) {
            $this->postJson('/api/v1/auth/login', $body)->assertUnauthorized();
        }

        $this->postJson('/api/v1/auth/login', $body)->assertStatus(429)->assertJsonPath('code', 'TOO_MANY_REQUESTS');
    }

    public function test_an_idle_token_expires_but_a_used_one_stays(): void
    {
        $user = $this->makeUser(Role::Customer);
        $token = $user->createToken('test')->plainTextToken;
        $me = function () use ($token) {
            $this->app['auth']->forgetGuards();

            return $this->withToken($token)->getJson('/api/v1/me');
        };

        $me()->assertOk();
        $this->travel(59)->minutes();
        $me()->assertOk();
        $this->travel(59)->minutes();
        $me()->assertOk();
        $this->travel(61)->minutes();
        $me()->assertUnauthorized()->assertJsonPath('code', 'TOKEN_EXPIRED');
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_suspending_a_user_ends_their_sessions(): void
    {
        $user = $this->makeUser(Role::Customer);
        $user->createToken('test');

        app(AccountService::class)->suspend($user, $this->makeUser(Role::Admin));

        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.suspended', 'target_id' => $user->id]);
        $this->postJson('/api/v1/auth/login', ['phone' => $user->phone, 'password' => self::PASSWORD])
            ->assertForbidden()->assertJsonPath('code', 'ACCOUNT_SUSPENDED');
    }

    public function test_a_password_is_reset_with_the_code_sent_by_sms(): void
    {
        $sms = new class implements SmsGateway
        {
            public string $last = '';

            public function send(string $phone, string $message): void
            {
                $this->last = $message;
            }
        };
        $this->app->instance(SmsGateway::class, $sms);
        $user = $this->makeUser(Role::Customer);

        $this->postJson('/api/v1/auth/password/otp', ['phone' => $user->phone])->assertNoContent();
        preg_match('/\d{6}/', $sms->last, $match);
        $reset = ['phone' => $user->phone, 'password' => 'newpass-123'];

        $this->postJson('/api/v1/auth/password/reset', [...$reset, 'code' => $match[0] === '000000' ? '111111' : '000000'])
            ->assertUnprocessable()->assertJsonPath('code', 'INVALID_CODE');
        $this->postJson('/api/v1/auth/password/reset', [...$reset, 'code' => $match[0]])->assertNoContent();
        $this->postJson('/api/v1/auth/login', ['phone' => $user->phone, 'password' => 'newpass-123'])->assertOk();
    }

    public function test_changing_the_password_needs_the_current_one(): void
    {
        $user = $this->makeUser(Role::Customer);
        $user->createToken('other phone');

        $this->actingWith($user)->putJson('/api/v1/me/password', ['current_password' => 'nope-1234', 'password' => 'newpass-123'])
            ->assertUnprocessable()->assertJsonPath('code', 'WRONG_PASSWORD');
        $this->actingWith($user)->putJson('/api/v1/me/password', ['current_password' => self::PASSWORD, 'password' => 'newpass-123'])
            ->assertNoContent();
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_deleting_an_account_removes_the_personal_data(): void
    {
        $user = $this->makeUser(Role::Customer, ['name' => 'Sara']);

        $this->actingWith($user)->deleteJson('/api/v1/me')->assertNoContent();

        $row = User::withTrashed()->find($user->id);
        $this->assertTrue($row->trashed());
        $this->assertSame(['Deleted user', 'deleted-'.$user->id, null], [$row->name, $row->phone, $row->delivery_address]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_each_role_is_limited_to_its_own_endpoints(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');
        $this->actingWith($this->makeUser(Role::Driver))->getJson('/api/v1/orders')
            ->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');
        $this->actingWith($this->makeUser(Role::Customer))->getJson('/api/v1/driver/deliveries')->assertForbidden();
        $this->actingWith($this->makeUser(Role::Merchant))->deleteJson('/api/v1/me')->assertForbidden();
        $this->assertSame(0, AuditLog::count());
    }

    public function test_the_health_check_reports_the_database(): void
    {
        $this->getJson('/health')->assertOk()->assertExactJson(['status' => 'ok', 'db' => 'ok']);
    }
}
