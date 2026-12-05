<?php

namespace App\Models;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'item_name',
        'description',
        'price',
        'brand_name',
        'status',
        'item_image',
        'is_sold',
    ];

    public function user()
    {
        return $this->belongsTo(Like::class);
    }

    public function likes()
    {
        return $this->hasMany(Like::class);
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    public function purchase()
    {
        return $this->hasOne(Purchase::class);
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'item_categories');
    }

    public function chats()
    {
        return $this->hasMany(Chat::class);
    }

    public function ratings()
    {
        return $this->hasMany(Rating::class);
    }

    // 出品者本人が削除できない理由。削除できる場合はnull
    public function deleteBlockedReason(): ?string
    {
        if ($this->is_protected) {
            return '初期データの商品は削除できません';
        }
        if ($this->is_sold || $this->purchase()->exists()) {
            return '売却済みの商品は削除できません';
        }
        if ($this->chats()->exists()) {
            return '取引チャットがある商品は削除できません';
        }

        return null;
    }

    // 他の商品やプロフィールが同じ画像を使っていなければ、ファイルを削除する
    public function deleteImageIfUnused(): void
    {
        $path = (string) $this->item_image;

        if (!Str::startsWith($path, 'storage/images/')
            || self::where('item_image', $path)->exists()
            || User::where('profile_image', $path)->exists()) {
            return;
        }

        Storage::delete('public/images/' . basename($path));
    }

    public function scopeKeywordSearch($query, $keyword)
    {
        if (!empty($keyword)) {
            $query->where('item_name', 'like', '%' . $keyword . '%');
        }
    }

    public function itemStore($user_id, $data, $dir, $file_name)
    {
        $this->user_id = $user_id;
        $this->item_name = $data['item_name'];
        $this->description = $data['description'];
        $this->price = $data['price'];
        $this->brand_name = $data['brand_name'] ?? null;
        $this->status = $data['status'];
        $this->item_image = 'storage/' . $dir . '/' . $file_name;
        $this->is_sold = FALSE;
        $this->save();
    }
}
