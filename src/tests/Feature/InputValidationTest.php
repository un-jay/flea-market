<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Chat;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * 画面を通さずに送られた不正な値を、サーバー側で拒否できること
 */
class InputValidationTest extends TestCase
{
    use RefreshDatabase;

    private function createChat(): array
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $item = Item::factory()->create(['user_id' => $seller->id]);
        $chat = Chat::create([
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
            'item_id' => $item->id,
            'is_completed' => false,
        ]);

        return [$buyer, $seller, $item, $chat];
    }

    public function test_nested_categories_cannot_change_another_users_item()
    {
        Storage::fake();
        $category = Category::create(['category_name' => 'インテリア']);
        $othersItem = Item::factory()->create();

        $response = $this->actingAs(User::factory()->create())->post('/sell/create', [
            'item_name' => 'テスト商品',
            'description' => 'テスト説明文',
            'price' => 100,
            'brand_name' => 'test',
            'status' => '1',
            'categories' => [$category->id => ['item_id' => $othersItem->id]],
            'item_image' => UploadedFile::fake()->image('item.jpg'),
        ]);

        $response->assertSessionHasErrors("categories.{$category->id}");
        $this->assertDatabaseMissing('item_categories', ['item_id' => $othersItem->id]);
    }

    public function test_score_must_be_between_1_and_5()
    {
        [$buyer, , $item] = $this->createChat();

        foreach ([0, 6, 100, -1, 'abc'] as $score) {
            $this->actingAs($buyer)->post("/chat/{$item->id}/complete", ['score' => $score])
                ->assertSessionHasErrors('score');
        }
        $this->assertDatabaseCount('ratings', 0);
    }

    public function test_seller_cannot_post_rating_before_buyer_completes()
    {
        [, $seller, $item] = $this->createChat();

        $this->actingAs($seller)->post("/chat/{$item->id}/complete", ['score' => 5])
            ->assertForbidden();
        $this->assertDatabaseCount('ratings', 0);
    }

    public function test_user_cannot_rate_themselves()
    {
        $user = User::factory()->create();
        $item = Item::factory()->create(['user_id' => $user->id]);
        Chat::create([
            'buyer_id' => $user->id,
            'seller_id' => $user->id,
            'item_id' => $item->id,
            'is_completed' => false,
        ]);

        $this->actingAs($user)->post("/chat/{$item->id}/complete", ['score' => 5])
            ->assertForbidden();
        $this->assertDatabaseCount('ratings', 0);
    }

    public function test_login_limit_cannot_be_bypassed_by_changing_letter_case()
    {
        User::factory()->create(['email' => 'target@example.com']);

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/login', ['email' => 'target@example.com', 'password' => 'wrong-password']);
        }

        $this->postJson('/login', ['email' => 'Target@Example.com', 'password' => 'wrong-password'])
            ->assertStatus(429);
    }
}
