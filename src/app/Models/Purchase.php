<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Purchase extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'item_id',
        'shipping_postal_code',
        'shipping_address',
        'shipping_building',
        'payment_method',
    ];

    public function users()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->belongsTo(Item::class);
    }

    public function purchaseStore($user_id, $item_id, $data)
    {
        $this->user_id = $user_id;
        $this->item_id = $item_id;
        $this->shipping_postal_code = $data['shipping_postal_code'];
        $this->shipping_address = $data['shipping_address'];
        $this->shipping_building = $data['shipping_building'] ?? null;
        $this->payment_method = $data['payment_method'];
        $this->save();
    }

    // 購入を記録して商品を売却済みにする。この購入者のものになればtrue
    public static function complete(int $user_id, int $item_id, array $data): bool
    {
        // 二重送信防止（仕様書には無い対応）：行ロックを取って「既に売却済みか」を確認してから
        // 購入処理を行うことで、同じ商品の購入レコードが重複作成されるのを防ぐ。
        return DB::transaction(function () use ($user_id, $item_id, $data) {
            $item = Item::where('id', $item_id)->lockForUpdate()->first();

            if ($item === null || (int) $item->user_id === $user_id) {
                return false;
            }

            // 決済画面からの戻りと通知の両方から呼ばれるため、本人の購入済みは成功とみなす
            if ($item->is_sold) {
                return self::where('item_id', $item->id)->where('user_id', $user_id)->exists();
            }

            (new self())->purchaseStore($user_id, $item->id, $data);

            $item->update(['is_sold' => 1]);
            $item->touch();

            return true;
        });
    }
}
