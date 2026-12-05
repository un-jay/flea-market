<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Requests\ChatMessageRequest;
use App\Http\Requests\CompleteRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use App\Mail\CompleteMail;
use App\Models\Item;
use App\Models\Chat;
use App\Models\ChatMessage;
use App\Models\User;
use App\Models\ChatNotification;
use App\Models\Rating;

class ChatController extends Controller
{
    // 取引チャット開始(購入希望者が商品詳細から開く)
    public function start($item_id, Chat $chatData)
    {
        $user = Auth::user();
        $item = Item::findOrFail($item_id);

        // 出品者は自分の商品に新しいチャットを作れない
        $isSeller = (int) $item->user_id === $user->id;
        if (!$isSeller && !Chat::where('item_id', $item->id)->where('buyer_id', $user->id)->exists()) {
            $chatData->chatStore($user->id, $item->user_id, $item->id);
        }

        return redirect('/chat/' . $item->id);
    }

    // 取引チャット画面。表示するだけで、チャットは作らない
    public function index(Request $request)
    {
        $chatter = Auth::user();
        $thisChat = $this->findOwnChat($request);
        if ($thisChat === null) {
            abort_if($request->filled('chat_id'), 404);

            return redirect('/item/' . $request->route('item_id'));
        }

        $isBuyer = $chatter->id === $thisChat->buyer_id;
        $partner = User::where('id', $isBuyer ? $thisChat->seller_id : $thisChat->buyer_id)->first();
        $chatMessages = ChatMessage::where('chat_id', $thisChat->id)->get();

        $items = Item::join('chats', 'items.id', '=', 'chats.item_id')
            ->leftJoin('chat_messages', 'chats.id', '=', 'chat_messages.chat_id')
            ->where(function ($query) use ($chatter) {
            $query->where('chats.buyer_id', $chatter->id)->orWhere('chats.seller_id', $chatter->id);
            })
            ->where('chats.is_completed', '!=', true)
            ->select('items.*', 'chats.id as chat_id', 'chats.buyer_id as chat_buyer_id')
            ->selectRaw('MAX(chat_messages.created_at) as latest_message_at')
            ->groupBy('items.id', 'chats.id')
            ->orderByDesc('latest_message_at')
            ->get();
        // $itemsは完了済みの取引を除いたサイドバー表示用の一覧なので、
        // 取引が完了した後に自分のチャット画面を開くと$thisItemがそこに
        // 含まれず取得できなくなってしまう。現在表示中の商品は完了有無に
        // 関わらず取得できるよう、別クエリで取得する
        $thisItem = Item::findOrFail($thisChat->item_id);
        // 同じ商品に複数の購入希望者がいる場合に、サイドバーで区別するための名前
        $buyerNames = User::whereIn('id', $items->pluck('chat_buyer_id'))->pluck('user_name', 'id');

        return view('chat', compact(
            'chatter',
            'thisChat',
            'items',
            'thisItem',
            'partner',
            'chatMessages',
            'isBuyer',
            'buyerNames'
        ));
    }

    // 取引チャット機能
    public function create(ChatMessageRequest $request, ChatMessage $chatMessageData, ChatNotification $chatNotificationData)
    {
        $chatter = Auth::user();
        // 表示中のチャット
        $thisChat = $this->findOwnChat($request);
        abort_if($thisChat === null, 404);
        // 取引相手
        $partnerId = $chatter->id === $thisChat->buyer_id ? $thisChat->seller_id : $thisChat->buyer_id;
        $chatMessage = $request->message;

        // 返信するので、自分宛ての未読は既読にする
        ChatNotification::where('chat_id', $thisChat->id)->where('receiver_id', $chatter->id)
            ->where('is_read', false)->update(['is_read' => true]);
        // 相手の未読件数に1を足す
        $messageCount = (int) ChatNotification::where('chat_id', $thisChat->id)->where('receiver_id', $partnerId)
            ->where('is_read', false)->max('message_count') + 1;

        // 添付画像は取引の当事者だけが見られるよう、公開フォルダの外に保存する
        $imagePath = $request->hasFile('image') ? $request->file('image')->store('chat-images') : null;

        $chatMessageData->chatMessageStore($thisChat->id, $chatter->id, $chatMessage, $imagePath);
        $chatNotificationData->chatNotificationStore($thisChat->id, $partnerId, $messageCount);

        return $this->redirectToChat($thisChat);
    }

    public function update(ChatMessageRequest $request)
    {
        $thisChatMessage = ChatMessage::where('id', $request->message_id)->first();

        if ($thisChatMessage === null || $thisChatMessage->sender_id !== Auth::id()) {
            abort(403);
        }

        $thisChatMessage->update([
            'message' => $request->message,
        ]);
        $thisChatMessage->touch();

        return $this->redirectToChat($thisChatMessage->chat);
    }

    public function delete(Request $request)
    {
        $thisChatMessage = ChatMessage::where('id', $request->message_id)->first();

        if ($thisChatMessage === null || $thisChatMessage->sender_id !== Auth::id()) {
            abort(403);
        }

        $chat = $thisChatMessage->chat;
        $receiverId = $thisChatMessage->sender_id === $chat->buyer_id ? $chat->seller_id : $chat->buyer_id;
        $imagePath = $thisChatMessage->image;

        DB::transaction(function () use ($thisChatMessage, $chat, $receiverId) {
            // 通知は必ず「このチャットの、このメッセージの受け手」に絞って扱う
            $unread = ChatNotification::where('chat_id', $chat->id)
                ->where('receiver_id', $receiverId)
                ->where('is_read', false);
            $unreadCount = (int) (clone $unread)->max('message_count');
            // 未読なのは送信者の新しい方からunreadCount件。削除対象がその中にあれば未読件数を1減らす
            $newerCount = ChatMessage::where('chat_id', $chat->id)
                ->where('sender_id', $thisChatMessage->sender_id)
                ->where('id', '>', $thisChatMessage->id)
                ->count();
            if ($newerCount < $unreadCount) {
                (clone $unread)->orderByDesc('message_count')->orderByDesc('id')->first()->delete();
            }

            $thisChatMessage->delete();
        });

        // 添付画像もあわせて削除する
        if ($thisChatMessage->hasPrivateImage()) {
            Storage::delete($imagePath);
        }

        return $this->redirectToChat($chat);
    }

    // 添付画像の表示(取引の当事者のみ)
    public function image(ChatMessage $chatMessage)
    {
        $chat = $chatMessage->chat;
        abort_unless(in_array(Auth::id(), [$chat->buyer_id, $chat->seller_id], true), 403);
        abort_unless($chatMessage->hasPrivateImage() && Storage::exists($chatMessage->image), 404);

        return Storage::response($chatMessage->image, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function complete(CompleteRequest $request, Rating $ratingData)
    {
        $chatter = Auth::user();
        $thisChat = $this->findOwnChat($request);
        abort_if($thisChat === null, 404);
        // 自分自身は評価できない
        abort_if($thisChat->buyer_id === $thisChat->seller_id, 403);
        $isBuyer = $chatter->id === $thisChat->buyer_id;
        // 出品者は購入者が取引を完了した後にだけ評価できる(FN013)。画面の表示だけでなくここでも確認する
        abort_if(!$isBuyer && !$thisChat->is_completed, 403);
        $partner = User::where('id', $isBuyer ? $thisChat->seller_id : $thisChat->buyer_id)->first();

        // 二重送信防止（仕様書には無い対応）：購入処理と同様、連打や通信の遅延・リトライで
        // 同じ相手への評価が複数回登録されてしまう可能性があるため、行ロックを取って
        // 「自分がこの取引を既に評価済みか」を確認してから登録する。
        $alreadyRated = DB::transaction(function () use ($thisChat, $chatter, $partner, $request, $ratingData) {
            $lockedChat = Chat::where('id', $thisChat->id)->lockForUpdate()->first();

            $existingRating = Rating::where('evaluator_id', $chatter->id)
                ->where('evaluated_id', $partner->id)
                ->where('item_id', $thisChat->item_id)
                ->exists();

            if ($existingRating) {
                // 既に評価済み（＝直前のリクエストで登録済み）なら何もしない
                return true;
            }

            $ratingData->ratingStore($chatter->id, $partner->id, $thisChat->item_id, $request->score);

            $lockedChat->update([
                'is_completed' => true,
            ]);
            $lockedChat->touch();

            return false;
        });

        if (!$alreadyRated) {
            // 取引完了・評価登録は既に成功しているため、メール送信の失敗が
            // それらを巻き込んで500エラーにならないよう分離する
            try {
                $mailMessage = '取引が完了しました';
                Mail::To($partner->email)->send(new CompleteMail($mailMessage));
            } catch (\Throwable $e) {
                Log::error('取引完了メールの送信に失敗しました', [
                    'chat_id' => $thisChat->id,
                    'to' => $partner->email,
                    'exception' => $e,
                ]);
            }
        }

        return redirect('/');
    }

    // ログイン中のユーザーが当事者のチャットを取得する
    private function findOwnChat(Request $request): ?Chat
    {
        $userId = Auth::id();
        $query = Chat::where('item_id', $request->route('item_id'))
            ->where(function ($query) use ($userId) {
                $query->where('buyer_id', $userId)->orWhere('seller_id', $userId);
            });

        // 出品者は同じ商品に複数のチャットを持つため、chat_idで指定する
        $chatId = $request->input('chat_id');
        if ($chatId !== null) {
            return $query->where('id', is_scalar($chatId) ? (int) $chatId : 0)->first();
        }

        // 指定がなければ、新しいメッセージがあるチャットを選ぶ
        return $query->orderByDesc(
            ChatMessage::selectRaw('COALESCE(MAX(id), 0)')->whereColumn('chat_id', 'chats.id')
        )->orderByDesc('id')->first();
    }

    private function redirectToChat(Chat $chat)
    {
        return redirect('/chat/' . $chat->item_id . '?chat_id=' . $chat->id);
    }
}
