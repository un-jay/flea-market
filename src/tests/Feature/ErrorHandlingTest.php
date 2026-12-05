<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 画面操作で500エラーになっていたケースの回帰テスト
 */
class ErrorHandlingTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_item_that_has_comments()
    {
        $item = Item::factory()->create();
        $commenter = User::factory()->create(['user_name' => 'コメントした人']);
        (new Comment())->commentStore($commenter->id, ['item_id' => $item->id, 'content' => '気になります']);

        $response = $this->get("/item/{$item->id}");

        $response->assertStatus(200);
        $response->assertSee('コメントした人');
        $response->assertSee('気になります');
    }

    public function test_commenter_private_data_is_not_passed_to_the_view()
    {
        $item = Item::factory()->create();
        $commenter = User::factory()->create();
        (new Comment())->commentStore($commenter->id, ['item_id' => $item->id, 'content' => '気になります']);

        $response = $this->get("/item/{$item->id}");

        $commentUser = $response->viewData('commentUsers')[0];
        $this->assertArrayNotHasKey('email', $commentUser);
        $this->assertArrayNotHasKey('address', $commentUser);
    }

    public function test_user_without_building_name_can_purchase()
    {
        $buyer = User::factory()->create();
        $item = Item::factory()->create(['is_sold' => false]);

        // 建物名が未登録の場合、購入画面はshipping_buildingを送信しない
        $response = $this->actingAs($buyer)->post("/purchase/{$item->id}/create", [
            'payment_method' => '1',
            'shipping_postal_code' => '106-6118',
            'shipping_address' => '東京都港区六本木6-10-1',
        ]);

        $response->assertRedirect('/mypage?tab=buy');
        $this->assertDatabaseHas('purchases', [
            'user_id' => $buyer->id,
            'item_id' => $item->id,
            'shipping_building' => null,
        ]);
    }
}
