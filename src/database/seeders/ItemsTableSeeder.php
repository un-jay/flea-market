<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ItemsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::table('items')->insert([
            "id" => 1,
            "user_id" => 1,
            'item_name' => '腕時計',
            'price' => 15000,
            'description' => 'スタイリッシュなデザインのメンズ腕時計',
            'item_image' => 'images/items/watch.jpg',
            'status' => 1,
            'brand_name' => 'TOKINOWA',
            'is_sold' => 0,
            'is_protected' => true,
            'created_at' => now()->subDays(rand(0, 3650)),
            'updated_at' => now(),
        ]);

        DB::table('items')->insert([
            "id" => 2,
            "user_id" => 1,
            'item_name' => 'HDD',
            'price' => 5000,
            'description' => '高速で信頼性の高いハードディスク',
            'item_image' => 'images/items/hdd.jpg',
            'status' => 2,
            'brand_name' => 'DATAKURA',
            'is_sold' => 0,
            'is_protected' => true,
            'created_at' => now()->subDays(rand(0, 3650)),
            'updated_at' => now(),
        ]);

        DB::table('items')->insert([
            "id" => 3,
            "user_id" => 1,
            'item_name' => '玉ねぎ3束',
            'price' => 300,
            'description' => '新鮮な玉ねぎ3束のセット',
            'item_image' => 'images/items/onions.jpg',
            'status' => 3,
            'brand_name' => 'みほん農園',
            'is_sold' => 0,
            'is_protected' => true,
            'created_at' => now()->subDays(rand(0, 3650)),
            'updated_at' => now(),
        ]);

        DB::table('items')->insert([
            "id" => 4,
            "user_id" => 1,
            'item_name' => '革靴',
            'price' => 4000,
            'description' => 'クラシックなデザインの革靴',
            'item_image' => 'images/items/leather-shoes.jpg',
            'status' => 4,
            'brand_name' => 'TOKOTEKU',
            'is_sold' => 0,
            'is_protected' => true,
            'created_at' => now()->subDays(rand(0, 3650)),
            'updated_at' => now(),
        ]);

        DB::table('items')->insert([
            "id" => 5,
            "user_id" => 1,
            'item_name' => 'ノートPC',
            'price' => 45000,
            'description' => '高性能なノートパソコン',
            'item_image' => 'images/items/laptop.jpg',
            'status' => 1,
            'brand_name' => 'PASOMIRU',
            'is_sold' => 1,
            'is_protected' => true,
            'created_at' => now()->subDays(rand(0, 3650)),
            'updated_at' => now(),
        ]);

        DB::table('items')->insert([
            "id" => 6,
            "user_id" => 2,
            'item_name' => 'マイク',
            'price' => 8000,
            'description' => '高音質のレコーディング用マイク',
            'item_image' => 'images/items/microphone.jpg',
            'status' => 2,
            'brand_name' => 'DATAKURA',
            'is_sold' => 0,
            'is_protected' => true,
            'created_at' => now()->subDays(rand(0, 3650)),
            'updated_at' => now(),
        ]);

        DB::table('items')->insert([
            "id" => 7,
            "user_id" => 2,
            'item_name' => 'ショルダーバッグ',
            'price' => 3500,
            'description' => 'おしゃれなショルダーバッグ',
            'item_image' => 'images/items/shoulder-bag.jpg',
            'status' => 3,
            'brand_name' => 'MIYABINE',
            'is_sold' => 1,
            'is_protected' => true,
            'created_at' => now()->subDays(rand(0, 3650)),
            'updated_at' => now(),
        ]);

        DB::table('items')->insert([
            "id" => 8,
            "user_id" => 2,
            'item_name' => 'タンブラー',
            'price' => 500,
            'description' => '使いやすいタンブラー',
            'item_image' => 'images/items/tumbler.jpg',
            'status' => 4,
            'brand_name' => 'NUKUMO',
            'is_sold' => 0,
            'is_protected' => true,
            'created_at' => now()->subDays(rand(0, 3650)),
            'updated_at' => now(),
        ]);

        DB::table('items')->insert([
            "id" => 9,
            "user_id" => 2,
            'item_name' => 'コーヒーミル',
            'price' => 4000,
            'description' => '手動のコーヒーミル',
            'item_image' => 'images/items/coffee-mill.jpg',
            'status' => 1,
            'brand_name' => 'KORIMAME',
            'is_sold' => 0,
            'is_protected' => true,
            'created_at' => now()->subDays(rand(0, 3650)),
            'updated_at' => now(),
        ]);

        DB::table('items')->insert([
            "id" => 10,
            "user_id" => 2,
            'item_name' => 'メイクセット',
            'price' => 2500,
            'description' => '便利なメイクアップセット',
            'item_image' => 'images/items/makeup-set.jpg',
            'status' => 2,
            'brand_name' => 'HOHOBENI',
            'is_sold' => 0,
            'is_protected' => true,
            'created_at' => now()->subDays(rand(0, 3650)),
            'updated_at' => now(),
        ]);
    }
}
