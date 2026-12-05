<?php

namespace Tests\Feature;

use App\Models\Chat;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ItemDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_seller_can_delete_own_item_and_its_image()
    {
        Storage::fake('local');
        Storage::put('public/images/mine.jpg', 'x');
        $item = Item::factory()->create(['item_image' => 'storage/images/mine.jpg']);
        $seller = User::find($item->user_id);

        $this->actingAs($seller)->get("/item/{$item->id}")->assertSee('この商品を削除する');
        $this->actingAs($seller)->post("/item/{$item->id}/delete")->assertRedirect('/mypage?tab=sell');

        $this->assertDatabaseMissing('items', ['id' => $item->id]);
        Storage::assertMissing('public/images/mine.jpg');
    }

    public function test_image_shared_with_another_item_is_kept()
    {
        Storage::fake('local');
        Storage::put('public/images/shared.jpg', 'x');
        $item = Item::factory()->create(['item_image' => 'storage/images/shared.jpg']);
        Item::factory()->create(['item_image' => 'storage/images/shared.jpg']);

        $this->actingAs(User::find($item->user_id))->post("/item/{$item->id}/delete")->assertRedirect();

        Storage::assertExists('public/images/shared.jpg');
    }

    public function test_other_user_cannot_delete_item()
    {
        $item = Item::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($other)->get("/item/{$item->id}")->assertDontSee('この商品を削除する');
        $this->actingAs($other)->post("/item/{$item->id}/delete")->assertForbidden();

        $this->assertDatabaseHas('items', ['id' => $item->id]);
    }

    public function test_guest_cannot_delete_item()
    {
        $item = Item::factory()->create();

        $this->post("/item/{$item->id}/delete")->assertRedirect('/login');

        $this->assertDatabaseHas('items', ['id' => $item->id]);
    }

    public function test_sold_item_cannot_be_deleted()
    {
        $item = Item::factory()->create(['is_sold' => true]);

        $this->assertCannotDelete($item);
    }

    public function test_item_with_chat_cannot_be_deleted()
    {
        $item = Item::factory()->create();
        Chat::create([
            'buyer_id' => User::factory()->create()->id,
            'seller_id' => $item->user_id,
            'item_id' => $item->id,
            'is_completed' => false,
        ]);

        $this->assertCannotDelete($item);
    }

    public function test_protected_item_cannot_be_deleted()
    {
        $item = Item::factory()->create();
        $item->is_protected = true;
        $item->save();

        $this->assertCannotDelete($item);
    }

    private function assertCannotDelete(Item $item): void
    {
        $seller = User::find($item->user_id);

        $this->actingAs($seller)->get("/item/{$item->id}")->assertDontSee('この商品を削除する');
        $this->actingAs($seller)->post("/item/{$item->id}/delete")->assertForbidden();

        $this->assertDatabaseHas('items', ['id' => $item->id]);
    }
}
