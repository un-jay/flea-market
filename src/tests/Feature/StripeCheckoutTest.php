<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\User;
use App\Services\StripeCheckout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Stripe\Checkout\Session;
use Tests\TestCase;

// Stripeには接続せず、決済画面の作成と取得だけを置き換えて確認する
class StripeCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private const WEBHOOK_SECRET = 'whsec_dummy';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.stripe.secret' => 'sk_test_dummy',
            'services.stripe.webhook_secret' => self::WEBHOOK_SECRET,
        ]);
    }

    private function input(string $method): array
    {
        return [
            'payment_method' => $method,
            'shipping_postal_code' => '106-6118',
            'shipping_address' => '東京都港区六本木6-10-1',
        ];
    }

    private function sessionData(User $buyer, Item $item, string $method, array $overrides = []): array
    {
        return array_merge([
            'id' => 'cs_test_1',
            'object' => 'checkout.session',
            'url' => 'https://checkout.stripe.com/c/pay/cs_test_1',
            'status' => 'complete',
            'payment_status' => 'paid',
            'metadata' => [
                'user_id' => (string) $buyer->id,
                'item_id' => (string) $item->id,
                'payment_method' => $method,
                'site' => parse_url(url('/'), PHP_URL_HOST),
            ],
        ], $overrides);
    }

    private function fakeStripe(string $methodName, array $sessionData): void
    {
        $this->partialMock(StripeCheckout::class, function ($mock) use ($methodName, $sessionData) {
            $mock->shouldReceive($methodName)->once()->andReturn(Session::constructFrom($sessionData));
        });
    }

    private function sendWebhook(array $session, string $secret)
    {
        $payload = json_encode([
            'id' => 'evt_test_1',
            'object' => 'event',
            'type' => 'checkout.session.completed',
            'data' => ['object' => $session],
        ]);
        $timestamp = time();
        $signature = hash_hmac('sha256', $timestamp . '.' . $payload, $secret);

        return $this->call('POST', '/stripe/webhook', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
            'CONTENT_TYPE' => 'application/json',
        ], $payload);
    }

    public function test_purchase_button_leads_to_stripe_without_recording_a_purchase()
    {
        $buyer = User::factory()->create();
        $item = Item::factory()->create(['price' => 1000]);
        $this->fakeStripe('createSession', $this->sessionData($buyer, $item, '2', ['status' => 'open']));

        $this->actingAs($buyer)->post("/purchase/{$item->id}/create", $this->input('2'))
            ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_1');

        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_paid_card_checkout_records_the_purchase()
    {
        $buyer = User::factory()->create();
        $item = Item::factory()->create(['price' => 1000]);
        $this->fakeStripe('retrieveSession', $this->sessionData($buyer, $item, '2'));

        $this->actingAs($buyer)->get("/purchase/{$item->id}/success?session_id=cs_test_1")
            ->assertRedirect('/mypage?tab=buy');

        $this->assertDatabaseHas('purchases', ['user_id' => $buyer->id, 'item_id' => $item->id]);
        $this->assertDatabaseHas('items', ['id' => $item->id, 'is_sold' => true]);
    }

    public function test_unpaid_card_checkout_does_not_record_the_purchase()
    {
        $buyer = User::factory()->create();
        $item = Item::factory()->create(['price' => 1000]);
        $this->fakeStripe('retrieveSession', $this->sessionData($buyer, $item, '2', [
            'status' => 'open',
            'payment_status' => 'unpaid',
        ]));

        $this->actingAs($buyer)->get("/purchase/{$item->id}/success?session_id=cs_test_1")
            ->assertRedirect("/purchase/{$item->id}");

        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_another_users_checkout_cannot_be_used()
    {
        $buyer = User::factory()->create();
        $item = Item::factory()->create(['price' => 1000]);
        $this->fakeStripe('retrieveSession', $this->sessionData($buyer, $item, '2'));

        $this->actingAs(User::factory()->create())
            ->get("/purchase/{$item->id}/success?session_id=cs_test_1")
            ->assertStatus(403);

        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_konbini_notification_records_the_purchase_once()
    {
        $buyer = User::factory()->create(['postal_code' => '106-6118', 'address' => '登録住所']);
        $item = Item::factory()->create(['price' => 1000]);
        $session = $this->sessionData($buyer, $item, '1', ['payment_status' => 'unpaid']);

        $this->sendWebhook($session, self::WEBHOOK_SECRET)->assertOk();
        $this->sendWebhook($session, self::WEBHOOK_SECRET)->assertOk();

        $this->assertDatabaseCount('purchases', 1);
        $this->assertDatabaseHas('items', ['id' => $item->id, 'is_sold' => true]);
    }

    public function test_notification_for_checkout_created_on_another_site_is_ignored()
    {
        $buyer = User::factory()->create();
        $item = Item::factory()->create(['price' => 1000]);
        $session = $this->sessionData($buyer, $item, '2');
        $session['metadata']['site'] = 'other.example.test';

        $this->sendWebhook($session, self::WEBHOOK_SECRET)->assertOk();

        $this->assertDatabaseCount('purchases', 0);
        $this->assertDatabaseHas('items', ['id' => $item->id, 'is_sold' => false]);
    }

    public function test_notification_with_wrong_signature_is_rejected()
    {
        $buyer = User::factory()->create();
        $item = Item::factory()->create(['price' => 1000]);

        $this->sendWebhook($this->sessionData($buyer, $item, '1'), 'whsec_wrong')->assertStatus(400);

        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_live_mode_key_is_refused()
    {
        config(['services.stripe.secret' => 'sk_live_dummy']);
        $buyer = User::factory()->create();
        $item = Item::factory()->create(['price' => 1000]);

        $this->actingAs($buyer)->post("/purchase/{$item->id}/create", $this->input('2'))
            ->assertSessionHasErrors('payment_method');

        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_payment_method_outside_amount_range_is_refused()
    {
        $buyer = User::factory()->create();
        $cheap = Item::factory()->create(['price' => 100]);
        $free = Item::factory()->create(['price' => 0]);

        $this->actingAs($buyer)->get("/purchase/{$cheap->id}")->assertSee('120円〜30万円の商品で利用できます');
        $this->actingAs($buyer)->post("/purchase/{$cheap->id}/create", $this->input('1'))
            ->assertSessionHasErrors('payment_method');
        $this->actingAs($buyer)->post("/purchase/{$free->id}/create", $this->input('2'))
            ->assertSessionHasErrors('payment_method');

        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_purchase_screen_says_no_real_charge_is_made()
    {
        $buyer = User::factory()->create();
        $item = Item::factory()->create(['price' => 1000]);

        $this->actingAs($buyer)->get("/purchase/{$item->id}")
            ->assertSee('実際の請求は発生しません')
            ->assertSee('4242 4242 4242 4242');
    }
}
