<?php

namespace Tests\Feature;

use App\Models\Chat;
use App\Models\ChatMessage;
use App\Models\ChatNotification;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * チャットの作成方法、相手ごとの表示、削除時の通知の扱い
 */
class ChatSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function startChat(User $buyer, Item $item): Chat
    {
        $this->actingAs($buyer)->post("/chat/{$item->id}/start");

        return Chat::where('item_id', $item->id)->where('buyer_id', $buyer->id)->firstOrFail();
    }

    private function send(User $sender, Chat $chat, string $message): ChatMessage
    {
        $this->actingAs($sender)->post("/chat/{$chat->item_id}/create", [
            'chat_id' => $chat->id,
            'message' => $message,
        ])->assertSessionHasNoErrors();

        return ChatMessage::latest('id')->first();
    }

    private function unreadCount(Chat $chat, int $receiverId): int
    {
        return (int) ChatNotification::where('chat_id', $chat->id)
            ->where('receiver_id', $receiverId)
            ->where('is_read', false)
            ->max('message_count');
    }

    public function test_opening_chat_url_does_not_create_a_chat()
    {
        $item = Item::factory()->create();

        $this->actingAs(User::factory()->create())->get("/chat/{$item->id}")
            ->assertRedirect("/item/{$item->id}");

        $this->assertDatabaseCount('chats', 0);
    }

    public function test_start_creates_only_one_chat_per_buyer()
    {
        $item = Item::factory()->create();
        $buyer = User::factory()->create();

        $this->startChat($buyer, $item);
        $this->startChat($buyer, $item);

        $this->assertDatabaseCount('chats', 1);
    }

    public function test_seller_cannot_start_chat_on_own_item()
    {
        $seller = User::factory()->create();
        $item = Item::factory()->create(['user_id' => $seller->id]);

        $this->actingAs($seller)->post("/chat/{$item->id}/start");

        $this->assertDatabaseCount('chats', 0);
    }

    public function test_seller_can_open_each_buyers_chat()
    {
        $seller = User::factory()->create();
        $item = Item::factory()->create(['user_id' => $seller->id]);
        $first = $this->startChat(User::factory()->create(), $item);
        $secondBuyer = User::factory()->create();
        $second = $this->startChat($secondBuyer, $item);
        $this->send($secondBuyer, $second, '二人目の購入希望者です');

        $this->actingAs($seller)->get("/chat/{$item->id}?chat_id={$first->id}")
            ->assertDontSee('二人目の購入希望者です')
            ->assertSee("chat_id={$second->id}", false);
        $this->actingAs($seller)->get("/chat/{$item->id}?chat_id={$second->id}")
            ->assertSee('二人目の購入希望者です');
        $this->actingAs($seller)->get('/mypage?tab=trade')
            ->assertSee("chat_id={$first->id}", false)
            ->assertSee("chat_id={$second->id}", false);
    }

    public function test_user_cannot_open_someone_elses_chat_by_id()
    {
        $item = Item::factory()->create();
        $chat = $this->startChat(User::factory()->create(), $item);

        $this->actingAs(User::factory()->create())->get("/chat/{$item->id}?chat_id={$chat->id}")
            ->assertNotFound();
    }

    public function test_deleting_message_changes_only_that_chats_unread_count()
    {
        $this->freezeTime(); // 同じ秒に作られた通知があっても取り違えないこと
        $buyer = User::factory()->create();
        $otherItem = Item::factory()->create();
        $otherChat = $this->startChat($buyer, $otherItem);
        $this->send($buyer, $otherChat, '別の出品者あて');
        $item = Item::factory()->create();
        $chat = $this->startChat($buyer, $item);
        $this->send($buyer, $chat, '1通目');
        $message = $this->send($buyer, $chat, '2通目');

        $this->actingAs($buyer)->post("/chat/{$item->id}/delete", ['message_id' => $message->id]);

        $this->assertSame(1, $this->unreadCount($chat, $chat->seller_id));
        $this->assertSame(1, $this->unreadCount($otherChat, $otherChat->seller_id));
    }

    public function test_deleting_already_read_message_keeps_unread_count()
    {
        $buyer = User::factory()->create();
        $item = Item::factory()->create();
        $chat = $this->startChat($buyer, $item);
        $seller = User::find($chat->seller_id);
        $readMessage = $this->send($buyer, $chat, '読まれたメッセージ');
        $this->send($seller, $chat, '返信'); // 返信した時点で出品者の未読は既読になる
        $this->send($buyer, $chat, '未読のメッセージ');

        $this->actingAs($buyer)->post("/chat/{$item->id}/delete", ['message_id' => $readMessage->id]);

        $this->assertSame(1, $this->unreadCount($chat, $seller->id));
    }
}
