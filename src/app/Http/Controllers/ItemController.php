<?php

namespace App\Http\Controllers;

use App\Http\Requests\CommentRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Item;
use App\Models\Category;
use App\Models\User;
use App\Models\Comment;
use App\Models\Like;
use App\Models\Chat;

class ItemController extends Controller
{
    // 商品詳細画面
    public function item($item_id)
    {
        $user = Auth::user();
        $item = Item::findOrFail($item_id);
        $likes = Like::where('item_id', $item_id)->get();
        $is_like = FALSE;
        $comments = Comment::where('item_id', $item_id)->get();
        $commentUsers = array();
        $is_comment = FALSE;

        $categories = $item->categories;
        $categoryNames = array();
        foreach ($categories as $category) {
            array_push($categoryNames, Category::where('id', $category->pivot->category_id)->first()->category_name);
        }

        // 認証ユーザ
        if (isset($user)) {
            foreach ($likes as $like) {
                $is_like = $like->isLike($user->id, $item_id);
            }
            foreach ($comments as $comment) {
                $is_comment = $comment->isComment($user->id, $comment->user_id);
            }
        }
        // コメント投稿者は表示に使う列だけを取り出す(メールアドレスや住所は画面に渡さない)
        foreach ($comments as $comment) {
            $commentUser = User::select('user_name', 'profile_image')->where('id', $comment->user_id)->first();
            array_push($commentUsers, array_merge($comment->toArray(), $commentUser->toArray()));
        }
        // 未ログインの場合は「自分のコメント」は存在しない
        $isMyCommentList = [];
        foreach ($commentUsers as $commentUser) {
            $isMyCommentList[$commentUser['user_id']] = $user !== null && $commentUser['user_id'] == $user->id;
        }

        // 出品者には、購入希望者とのチャットがある場合だけ入口を表示する
        $isSeller = $user !== null && (int) $item->user_id === $user->id;
        $hasSellerChats = $isSeller && Chat::where('item_id', $item->id)->where('seller_id', $user->id)->exists();

        // 削除は出品者本人だけ。できない場合は理由を表示する
        $deleteBlockedReason = $isSeller ? $item->deleteBlockedReason() : null;

        return view('item', compact('deleteBlockedReason', 'user', 'item', 'categoryNames', 'likes', 'is_like', 'commentUsers', 'is_comment', 'isMyCommentList', 'isSeller', 'hasSellerChats'));
    }

    // 商品削除機能
    public function destroy($item_id)
    {
        $user = Auth::user();

        $item = DB::transaction(function () use ($user, $item_id) {
            // 削除と購入が同時に行われないように行ロックを取ってから確認する
            $item = Item::where('id', $item_id)->lockForUpdate()->firstOrFail();

            abort_unless((int) $item->user_id === $user->id, 403);
            abort_if($item->deleteBlockedReason() !== null, 403);

            $item->delete();

            return $item;
        });

        $item->deleteImageIfUnused();

        return redirect('/mypage?tab=sell');
    }

    // コメント機能
    public function comment($item_id, CommentRequest $request, Comment $comment)
    {
        $user = Auth::user();
        // 対象の商品はURLで決める(送信内容のitem_idは使わない)。存在しない商品は404
        $item = Item::findOrFail($item_id);

        $comment->commentStore($user->id, $item->id, $request->input('content'));

        return back();
    }

    // いいね追加機能
    public function storeLike($item_id, Like $like)
    {
        $user = Auth::user();
        $item_id = Item::findOrFail($item_id)->id;
        $like_id = $like->id;
        $is_like = $like->isLike($user->id, $item_id);

        if(!$is_like) {
            $like->likeStore($user->id, $item_id);
            return back();
        }
        return back();
    }

    // いいね削除機能
    public function destroyLike($item_id, Like $like)
    {
        $user = Auth::user();
        $thisLike = Like::where('user_id', $user->id)->where('item_id', $item_id)->first();

        if ($thisLike !== null) {
            $like->likeDestroy($thisLike->id);
        }

        return back();
    }
}
