<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 投入済みのダミー商品の画像を、リポジトリに入れた写真に置き換える。
 *
 * 写真の出典と利用条件は docs/image-credits.md を参照。
 * 本番はシーダーを再実行しないため、デプロイ時の migrate で書き換える。
 * 元の画像URLのままの行だけを対象にし、画像以外の列(売り切れの状態など)と、
 * 利用者が出品した商品は変えない。空のDB(新規構築・テスト)では何もしない。
 */
return new class extends Migration
{
    public function up()
    {
        $oldBase = 'https://coachtech-matter.s3.ap-northeast-1.amazonaws.com/image/';

        // 旧画像のファイル名 => public/images/items の写真
        $images = [
            'Armani+Mens+Clock.jpg' => 'watch.jpg',
            'HDD+Hard+Disk.jpg' => 'hdd.jpg',
            'iLoveIMG+d.jpg' => 'onions.jpg',
            'Leather+Shoes+Product+Photo.jpg' => 'leather-shoes.jpg',
            'Living+Room+Laptop.jpg' => 'laptop.jpg',
            'Music+Mic+4632231.jpg' => 'microphone.jpg',
            'Purse+fashion+pocket.jpg' => 'shoulder-bag.jpg',
            'Tumbler+souvenir.jpg' => 'tumbler.jpg',
            'Waitress+with+Coffee+Grinder.jpg' => 'coffee-mill.jpg',
            '%E5%A4%96%E5%87%BA%E3%83%A1%E3%82%A4%E3%82%AF%E3%82%A2%E3%83%83%E3%83%95%E3%82%9A%E3%82%BB%E3%83%83%E3%83%88.jpg' => 'makeup-set.jpg',
        ];

        foreach ($images as $old => $new) {
            DB::table('items')
                ->where('item_image', $oldBase . $old)
                ->update(['item_image' => 'images/items/' . $new]);
        }
    }

    public function down()
    {
        // 元の画像に戻す必要はないため、何もしない
    }
};
