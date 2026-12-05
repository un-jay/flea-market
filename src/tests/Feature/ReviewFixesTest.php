<?php

namespace Tests\Feature;

use App\Models\Chat;
use App\Models\ChatMessage;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewFixesTest extends TestCase
{
    use RefreshDatabase;

    private function purchaseInput(): array
    {
        return [
            'payment_method' => '1',
            'shipping_postal_code' => '106-6118',
            'shipping_address' => '東京都港区六本木6-10-1',
        ];
    }

    public function test_seller_cannot_purchase_own_item()
    {
        $seller = User::factory()->create();
        $item = Item::factory()->create(['user_id' => $seller->id]);

        $this->actingAs($seller)->get("/item/{$item->id}")->assertDontSee('購入手続きへ');
        $this->actingAs($seller)->get("/purchase/{$item->id}")->assertRedirect("/item/{$item->id}");
        $this->actingAs($seller)->post("/purchase/{$item->id}/create", $this->purchaseInput())->assertStatus(403);

        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_sold_item_cannot_be_opened_for_purchase()
    {
        $buyer = User::factory()->create();
        $item = Item::factory()->create(['is_sold' => true]);

        $this->actingAs($buyer)->get("/item/{$item->id}")
            ->assertSee('この商品は売り切れました')
            ->assertDontSee('購入手続きへ');
        $this->actingAs($buyer)->get("/purchase/{$item->id}")->assertRedirect("/item/{$item->id}");
    }

    public function test_too_long_profile_values_are_rejected()
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/mypage/profile/upload', [
            'user_name' => str_repeat('a', 256),
            'postal_code' => '150-0001',
            'address' => str_repeat('a', 256),
            'building' => str_repeat('a', 256),
        ])->assertSessionHasErrors(['user_name', 'address', 'building']);
    }

    public function test_too_long_item_name_and_too_large_price_are_rejected()
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/sell/create', [
            'item_name' => str_repeat('a', 256),
            'price' => 10000000,
        ])->assertSessionHasErrors(['item_name', 'price']);
    }

    public function test_invalid_shipping_address_is_not_saved()
    {
        $user = User::factory()->create(['postal_code' => '106-6118', 'address' => '元の住所']);
        $item = Item::factory()->create();
        $url = "/purchase/address/{$item->id}/upload";

        $this->actingAs($user)->post($url, ['postal_code' => '', 'address' => ''])
            ->assertSessionHasErrors(['postal_code', 'address']);
        $this->actingAs($user)->post($url, ['postal_code' => 'abc', 'address' => '住所'])
            ->assertSessionHasErrors('postal_code');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'postal_code' => '106-6118',
            'address' => '元の住所',
        ]);
    }

    public function test_comment_is_kept_after_validation_error()
    {
        $user = User::factory()->create();
        $item = Item::factory()->create();
        $comment = str_repeat('あ', 256);

        $this->actingAs($user)
            ->from("/item/{$item->id}")
            ->followingRedirects()
            ->post("/item/{$item->id}/comment", ['content' => $comment])
            ->assertSee('>' . $comment . '</textarea>', false);
    }

    public function test_search_form_does_not_put_csrf_token_in_url()
    {
        $response = $this->get('/');

        preg_match('/<form action="\/search".*?<\/form>/s', $response->getContent(), $form);
        $this->assertStringNotContainsString('_token', $form[0]);
    }

    public function test_guest_keeps_search_keyword_on_recommend_tab()
    {
        Item::factory()->create(['item_name' => '腕時計']);
        Item::factory()->create(['item_name' => '革靴']);

        $this->get('/?keyword=' . urlencode('腕時計'))
            ->assertSee('腕時計')
            ->assertDontSee('革靴');
    }

    public function test_array_search_parameters_do_not_cause_server_error()
    {
        $user = User::factory()->create();

        foreach (['/?keyword[]=a', '/search?keyword[]=a', '/search?is_mylist[]=1'] as $url) {
            $this->get($url)->assertOk();
            $this->actingAs($user)->get($url)->assertOk();
            auth()->logout();
        }
    }

    public function test_chat_edit_error_is_shown_above_the_edit_field()
    {
        $buyer = User::factory()->create();
        $item = Item::factory()->create();
        $chat = Chat::create([
            'buyer_id' => $buyer->id,
            'seller_id' => $item->user_id,
            'item_id' => $item->id,
            'is_completed' => false,
        ]);
        $message = ChatMessage::create([
            'chat_id' => $chat->id,
            'sender_id' => $buyer->id,
            'message' => '編集前のメッセージ',
        ]);

        $response = $this->actingAs($buyer)
            ->from("/chat/{$item->id}?chat_id={$chat->id}")
            ->followingRedirects()
            ->post("/chat/{$item->id}/update", [
                'chat_id' => $chat->id,
                'message_id' => $message->id,
                'message' => '',
            ]);

        $response->assertSeeInOrder(['本文を入力してください', '<textarea class="form__textarea"'], false);
    }
}
