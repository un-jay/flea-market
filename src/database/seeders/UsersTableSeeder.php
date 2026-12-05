<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UsersTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::table('users')->insert([
            "id" => 1,
            'user_name' => '出品者デモ',
            'email' => 'seller1@example.com',
            'password' => Hash::make('password'),
            'postal_code' => '000-0001',
            'address' => '東京都サンプル区見本町1-2-3',
            'building' => 'サンプルビル101',
            'created_at' => now()->subDays(rand(0, 3650)), // ランダムな過去の日付と時間を挿入
            'updated_at' => now(),
        ]);

        DB::table('users')->insert([
            "id" => 2,
            'user_name' => '出品者デモ2',
            'email' => 'seller2@example.com',
            'password' => Hash::make('password'),
            'created_at' => now()->subDays(rand(0, 3650)), // ランダムな過去の日付と時間を挿入
            'updated_at' => now(),
        ]);

        DB::table('users')->insert([
            "id" => 3,
            'user_name' => '購入者デモ',
            'email' => 'buyer@example.com',
            'password' => Hash::make('password'),
            'postal_code' => '000-0002',
            'address' => '東京都サンプル区見本町4-5-6',
            'building' => 'サンプルハイツ202',
            'created_at' => now()->subDays(rand(0, 3650)), // ランダムな過去の日付と時間を挿入
            'updated_at' => now(),
        ]);
    }
}
