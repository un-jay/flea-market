<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 投入済みのダミーデータを架空の内容に置き換える。
 *
 * 本番はシーダーを再実行しないため、デプロイ時の migrate で書き換える。
 * 元の値のままの行だけを対象にするので、利用者が変更した内容や追加したデータは変わらない。
 * 空のDB(新規構築・テスト)では何もしない。
 */
return new class extends Migration
{
    public function up()
    {
        // [商品ID, 商品名, 旧ブランド名, 新ブランド名]
        $items = [
            [1, '腕時計', 'Rolex', 'TOKINOWA'],
            [2, 'HDD', 'Elecom', 'DATAKURA'],
            [3, '玉ねぎ3束', 'JA', 'みほん農園'],
            [4, '革靴', 'Rolex', 'TOKOTEKU'],
            [5, 'ノートPC', 'Panasonic', 'PASOMIRU'],
            [6, 'マイク', 'Elecom', 'DATAKURA'],
            [7, 'ショルダーバッグ', 'COACH', 'MIYABINE'],
            [8, 'タンブラー', 'THERMOS', 'NUKUMO'],
            [9, 'コーヒーミル', 'DeLonghi', 'KORIMAME'],
            [10, 'メイクセット', 'Shiseido', 'HOHOBENI'],
        ];

        foreach ($items as [$id, $name, $oldBrand, $newBrand]) {
            DB::table('items')
                ->where('id', $id)
                ->where('item_name', $name)
                ->where('brand_name', $oldBrand)
                ->update(['brand_name' => $newBrand]);
        }

        $users = [
            'mercari@coachtech.com' => [
                'email' => 'seller1@example.com',
                'user_name' => ['mercari', '出品者デモ'],
                'postal_code' => ['106-6118', '000-0001'],
                'address' => ['東京都港区六本木6-10-1', '東京都サンプル区見本町1-2-3'],
                'building' => ['六本木ヒルズ森タワー', 'サンプルビル101'],
            ],
            'amazon@coachtech.com' => [
                'email' => 'seller2@example.com',
                'user_name' => ['amazon', '出品者デモ2'],
            ],
            'rakuten@coachtech.com' => [
                'email' => 'buyer@example.com',
                'user_name' => ['rakuten', '購入者デモ'],
                'postal_code' => ['158-0094', '000-0002'],
                'address' => ['東京都世田谷区玉川1-14-1', '東京都サンプル区見本町4-5-6'],
                'building' => ['楽天クリムゾンハウス', 'サンプルハイツ202'],
            ],
        ];

        foreach ($users as $oldEmail => $columns) {
            $newEmail = $columns['email'];
            unset($columns['email']);

            $user = DB::table('users')->where('email', $oldEmail)->first();
            // 新しいメールアドレスが登録済みの場合は、一意制約の違反を避けて何もしない
            if ($user === null || DB::table('users')->where('email', $newEmail)->exists()) {
                continue;
            }

            $changes = ['email' => $newEmail];
            foreach ($columns as $column => [$old, $new]) {
                if ($user->{$column} === $old) {
                    $changes[$column] = $new;
                }
            }

            DB::table('users')->where('id', $user->id)->update($changes);
        }
    }

    public function down()
    {
        // 実在の名称に戻す必要はないため、何もしない
    }
};
