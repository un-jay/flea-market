<?php

namespace Tests\Feature;

use App\Models\Chat;
use App\Models\ChatMessage;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * アップロードしたファイルの保存名と、チャット添付画像の閲覧制限
 */
class UploadSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake();
    }

    // 中身はPNGだが、利用者が自由なファイル名を付けたアップロードを再現する
    private function pngNamed(string $clientName): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'upload');
        file_put_contents($path, UploadedFile::fake()->image('a.png')->getContent() . '<script></script>');

        return new UploadedFile($path, $clientName, 'image/png', null, true);
    }

    private function updateProfileImage(User $user, UploadedFile $file): string
    {
        $this->actingAs($user)->post('/mypage/profile/upload', [
            'user_name' => $user->user_name,
            'postal_code' => '150-0001',
            'address' => '東京都渋谷区神宮前1-1-1',
            'profile_image' => $file,
        ])->assertSessionHasNoErrors();

        return $user->refresh()->profile_image;
    }

    private function createChat(): array
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $item = Item::factory()->create(['user_id' => $seller->id]);
        $chat = Chat::create([
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
            'item_id' => $item->id,
            'is_completed' => false,
        ]);

        return [$buyer, $seller, $item, $chat];
    }

    private function sendImage(User $sender, Item $item): ChatMessage
    {
        $this->actingAs($sender)->post("/chat/{$item->id}/create", [
            'message' => '画像を送ります',
            'image' => UploadedFile::fake()->image('photo.png'),
        ])->assertSessionHasNoErrors();

        return ChatMessage::latest('id')->first();
    }

    public function test_extension_is_decided_by_content_not_by_client_name()
    {
        $path = $this->updateProfileImage(User::factory()->create(), $this->pngNamed('marker.html'));

        $this->assertStringEndsWith('.png', $path);
        $this->assertStringNotContainsString('marker', $path);
    }

    public function test_same_client_name_does_not_overwrite_another_users_file()
    {
        $first = $this->updateProfileImage(User::factory()->create(), $this->pngNamed('same.png'));
        $second = $this->updateProfileImage(User::factory()->create(), $this->pngNamed('same.png'));

        $this->assertNotSame($first, $second);
    }

    public function test_chat_image_is_stored_outside_the_public_folder()
    {
        [$buyer, , $item] = $this->createChat();

        $message = $this->sendImage($buyer, $item);

        $this->assertStringStartsWith('chat-images/', $message->image);
        Storage::assertExists($message->image);
    }

    public function test_guest_cannot_view_chat_image()
    {
        [, , , $chat] = $this->createChat();
        $message = new ChatMessage();
        $message->chatMessageStore($chat->id, $chat->buyer_id, '画像', 'chat-images/dummy.png');

        $this->get("/chat-images/{$message->id}")->assertRedirect('/login');
    }

    public function test_only_participants_can_view_chat_image()
    {
        [$buyer, $seller, $item] = $this->createChat();
        $message = $this->sendImage($buyer, $item);

        $this->actingAs($seller)->get("/chat-images/{$message->id}")->assertOk();
        $this->actingAs(User::factory()->create())->get("/chat-images/{$message->id}")->assertForbidden();
    }

    public function test_deleting_message_removes_its_image()
    {
        [$buyer, , $item] = $this->createChat();
        $message = $this->sendImage($buyer, $item);

        $this->actingAs($buyer)->post("/chat/{$item->id}/delete", ['message_id' => $message->id]);

        Storage::assertMissing($message->image);
    }
}
