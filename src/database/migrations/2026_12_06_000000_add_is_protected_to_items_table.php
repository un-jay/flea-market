<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 削除できない商品の目印を追加する。
 *
 * 公開デモはアカウントのパスワードを公開しているため、初期データの商品は
 * 誰も削除できないようにする。投入済みのDBでは、ここで目印を付ける。
 */
return new class extends Migration
{
    public function up()
    {
        Schema::table('items', function (Blueprint $table) {
            $table->boolean('is_protected')->default(false);
        });

        $initialItems = [
            1 => '腕時計',
            2 => 'HDD',
            3 => '玉ねぎ3束',
            4 => '革靴',
            5 => 'ノートPC',
            6 => 'マイク',
            7 => 'ショルダーバッグ',
            8 => 'タンブラー',
            9 => 'コーヒーミル',
            10 => 'メイクセット',
        ];

        foreach ($initialItems as $id => $name) {
            DB::table('items')->where('id', $id)->where('item_name', $name)->update(['is_protected' => true]);
        }
    }

    public function down()
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn('is_protected');
        });
    }
};
