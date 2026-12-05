<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ItemIdFromUrlTest extends TestCase
{
    use RefreshDatabase;

    public function test_comment_is_saved_to_the_item_in_the_url()
    {
        $user = User::factory()->create();
        $item = Item::factory()->create();
        $otherItem = Item::factory()->create();

        $this->actingAs($user)
            ->post("/item/{$item->id}/comment", ['item_id' => $otherItem->id, 'content' => 'URLの商品へ'])
            ->assertRedirect();

        $this->assertDatabaseHas('comments', ['item_id' => $item->id, 'content' => 'URLの商品へ']);
        $this->assertDatabaseMissing('comments', ['item_id' => $otherItem->id]);
    }

    public function test_comment_and_like_work_without_item_id_in_the_body()
    {
        $user = User::factory()->create();
        $item = Item::factory()->create();

        $this->actingAs($user)->post("/item/{$item->id}/comment", ['content' => '本文だけ'])->assertRedirect();
        $this->actingAs($user)->post("/item/{$item->id}/like/store")->assertRedirect();

        $this->assertDatabaseHas('comments', ['item_id' => $item->id]);
        $this->assertDatabaseHas('likes', ['user_id' => $user->id, 'item_id' => $item->id]);
    }

    public function test_unknown_item_returns_404()
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/item/999/comment', ['content' => 'x'])->assertNotFound();
        $this->actingAs($user)->post('/item/999/like/store')->assertNotFound();
    }
}
