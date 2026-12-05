<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoDataMigrationTest extends TestCase
{
    use RefreshDatabase;

    private function runMigration(): void
    {
        (require database_path('migrations/2026_12_05_000000_replace_demo_data_with_fictional.php'))->up();
    }

    public function test_original_demo_data_is_replaced()
    {
        $user = User::factory()->create([
            'email' => 'mercari@coachtech.com',
            'user_name' => 'mercari',
            'address' => '東京都港区六本木6-10-1',
        ]);
        $item = Item::factory()->create(['id' => 4, 'item_name' => '革靴', 'brand_name' => 'Rolex']);

        $this->runMigration();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'seller1@example.com',
            'user_name' => '出品者デモ',
            'address' => '東京都サンプル区見本町1-2-3',
        ]);
        $this->assertDatabaseHas('items', ['id' => $item->id, 'brand_name' => 'TOKOTEKU']);
    }

    public function test_changed_or_added_data_is_kept()
    {
        $user = User::factory()->create([
            'email' => 'mercari@coachtech.com',
            'user_name' => '変更した名前',
        ]);
        $item = Item::factory()->create(['id' => 11, 'item_name' => '革靴', 'brand_name' => 'Rolex']);

        $this->runMigration();

        $this->assertDatabaseHas('users', ['id' => $user->id, 'user_name' => '変更した名前']);
        $this->assertDatabaseHas('items', ['id' => $item->id, 'brand_name' => 'Rolex']);
    }
}
