<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SellValidationTest extends TestCase
{
    use RefreshDatabase;

    private function input(array $overrides = []): array
    {
        return array_merge([
            'item_image' => UploadedFile::fake()->image('item.jpg'),
            'item_name' => '出品テスト',
            'description' => '説明です',
            'price' => 100,
            'status' => 1,
        ], $overrides);
    }

    public function test_missing_category_shows_message_on_the_form()
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/sell')
            ->followingRedirects()
            ->post('/sell/create', $this->input())
            ->assertSee('商品のカテゴリーを入力して下さい');

        $this->assertDatabaseCount('items', 0);
    }

    public function test_item_can_be_listed_without_brand_name()
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $category = Category::create(['category_name' => '家電']);

        $this->actingAs($user)
            ->post('/sell/create', $this->input(['categories' => [$category->id]]))
            ->assertRedirect('/mypage?tab=sell');

        $this->assertDatabaseHas('items', ['item_name' => '出品テスト', 'brand_name' => null]);
    }
}
