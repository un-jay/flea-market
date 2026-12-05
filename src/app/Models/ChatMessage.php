<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChatMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'chat_id',
        'sender_id',
        'message',
    ];

    public function chat()
    {
        return $this->belongsTo(Chat::class);
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function chatMessageStore($chat_id, $sender_id, $chatMessage, $imagePath)
    {
        $this->chat_id = $chat_id;
        $this->sender_id = $sender_id;
        $this->message = $chatMessage;
        $this->image = $imagePath;
        $this->save();
    }

    // 公開フォルダの外に保存した画像かどうか(以前の形式は"storage/"で始まる)
    public function hasPrivateImage()
    {
        return $this->image !== null && str_starts_with($this->image, 'chat-images/');
    }

    public function imageUrl()
    {
        return $this->hasPrivateImage() ? url('/chat-images/' . $this->id) : asset($this->image);
    }
}
