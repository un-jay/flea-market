<?php

namespace Tests\Feature;

use App\Models\Item;
use Database\Seeders\ItemsTableSeeder;
use Database\Seeders\UsersTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoItemImageTest extends TestCase
{
    use RefreshDatabase;

    private const OLD_BASE = 'https://coachtech-matter.s3.ap-northeast-1.amazonaws.com/image/';

    private function runMigration(): void
    {
        (require database_path('migrations/2026_12_25_000000_replace_demo_item_images.php'))->up();
    }

    public function test_seeded_items_use_images_in_public_folder()
    {
        $this->seed([UsersTableSeeder::class, ItemsTableSeeder::class]);

        $images = Item::pluck('item_image');

        $this->assertCount(10, $images->unique());
        foreach ($images as $image) {
            $this->assertStringStartsWith('images/items/', $image);
            $this->assertFileExists(public_path($image));
        }
    }

    public function test_original_demo_images_are_replaced()
    {
        $watch = Item::factory()->sold()->create(['item_image' => self::OLD_BASE . 'Armani+Mens+Clock.jpg']);
        $makeup = Item::factory()->create([
            'item_image' => self::OLD_BASE . '%E5%A4%96%E5%87%BA%E3%83%A1%E3%82%A4%E3%82%AF%E3%82%A2%E3%83%83%E3%83%95%E3%82%9A%E3%82%BB%E3%83%83%E3%83%88.jpg',
        ]);
        $before = $watch->fresh()->getAttributes();

        $this->runMigration();

        $this->assertSame('images/items/makeup-set.jpg', $makeup->fresh()->item_image);
        // 画像以外の列は変わらない
        $this->assertEquals(
            array_merge($before, ['item_image' => 'images/items/watch.jpg']),
            $watch->fresh()->getAttributes()
        );
    }

    public function test_images_uploaded_by_users_are_kept()
    {
        $item = Item::factory()->create(['item_name' => '腕時計', 'item_image' => 'storage/images/mine.jpg']);

        $this->runMigration();

        $this->assertSame('storage/images/mine.jpg', $item->fresh()->item_image);
    }
}
