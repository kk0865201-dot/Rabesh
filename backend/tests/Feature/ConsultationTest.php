<?php

namespace Tests\Feature;

use App\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ConsultationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_customer_and_a_merchant_talk_about_a_part(): void
    {
        Storage::fake('public');
        $merchant = $this->makeUser(Role::Merchant);
        $part = $this->makePart($merchant);
        $customer = $this->makeUser(Role::Customer);

        $id = $this->actingWith($customer)->postJson('/api/v1/consultations', ['part_id' => $part->id])
            ->assertCreated()->assertJsonPath('data.merchant.id', $merchant->id)->json('data.id');
        $url = "/api/v1/consultations/{$id}/messages";

        $this->actingWith($customer)->postJson($url, [])->assertUnprocessable()->assertJsonPath('code', 'EMPTY_MESSAGE');
        $this->actingWith($customer)->post($url, ['body' => 'Does it fit?', 'photo' => UploadedFile::fake()->image('a.jpg')])
            ->assertCreated()->assertJsonPath('data.is_read', false);
        $this->assertCount(1, Storage::disk('public')->files('messages'));

        $this->actingWith($merchant)->getJson('/api/v1/consultations')->assertJsonPath('data.0.unread_count', 1);
        $this->actingWith($merchant)->getJson($url)->assertOk()->assertJsonPath('data.0.body', 'Does it fit?');
        $this->actingWith($merchant)->getJson('/api/v1/consultations')->assertJsonPath('data.0.unread_count', 0);

        $this->actingWith($this->makeUser(Role::Customer))->getJson($url)->assertForbidden();
        $this->actingWith($this->makeUser(Role::Merchant))->postJson($url, ['body' => 'x'])->assertForbidden();
    }
}
