<?php

namespace App\Http\Controllers;

use App\Http\Requests\PurchaseRequest;
use App\Models\Item;
use App\Models\Purchase;
use App\Services\StripeCheckout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\ApiErrorException;

class PurchaseController extends Controller
{
    // 商品購入画面
    public function purchase($item_id, StripeCheckout $stripe)
    {
        $user = Auth::user();
        $item = Item::findOrFail($item_id);

        // 自分の商品と売り切れの商品は購入画面を開けない
        if ((int) $item->user_id === $user->id || $item->is_sold) {
            return redirect('/item/' . $item->id);
        }

        $stripeEnabled = $stripe->isEnabled();
        $konbiniReason = $stripe->unavailableReason(StripeCheckout::KONBINI, $item->price);
        $cardReason = $stripe->unavailableReason(StripeCheckout::CARD, $item->price);

        return view('purchase', compact('user', 'item', 'stripeEnabled', 'konbiniReason', 'cardReason'));
    }

    // 商品購入処理
    public function create($item_id, PurchaseRequest $request, StripeCheckout $stripe)
    {
        $user = Auth::user();
        $data = $request->validated();
        $item = Item::findOrFail($item_id);

        abort_if((int) $item->user_id === $user->id, 403);

        // 二重送信などで既に売却済みなら何もしない
        if ($item->is_sold) {
            return redirect('/mypage?tab=buy');
        }

        if (!$stripe->isEnabled()) {
            Purchase::complete($user->id, $item->id, $data);

            return redirect('/mypage?tab=buy');
        }

        if (!$stripe->usesTestKey()) {
            Log::error('STRIPE_SECRET is not a test mode key.');

            return back()->withErrors(['payment_method' => '決済の設定に問題があるため購入できません']);
        }

        $method = (string) $data['payment_method'];
        $reason = $stripe->unavailableReason($method, $item->price);
        if ($reason !== null) {
            return back()->withErrors(['payment_method' => 'この支払い方法は' . $reason]);
        }

        try {
            $session = $stripe->createSession($item, $user->id, $method);
        } catch (ApiErrorException $e) {
            report($e);

            return back()->withErrors(['payment_method' => '決済画面を開けませんでした。時間をおいてお試しください']);
        }

        $stripe->rememberShipping($session->id, $data);

        return redirect()->away($session->url, 303);
    }

    // 決済画面から戻ってきたとき(カード支払い)
    public function success($item_id, Request $request, StripeCheckout $stripe)
    {
        abort_unless($stripe->usesTestKey(), 404);

        $sessionId = $request->query('session_id');
        if (!is_string($sessionId) || $sessionId === '') {
            return redirect('/purchase/' . (int) $item_id);
        }

        try {
            $session = $stripe->retrieveSession($sessionId);
        } catch (ApiErrorException $e) {
            report($e);

            return redirect('/item/' . (int) $item_id)->with('purchase_error', '決済の結果を確認できませんでした');
        }

        // URLのsession_idは信用せず、本人がこの商品について作った決済かを確かめる
        abort_unless(
            (int) ($session->metadata->user_id ?? 0) === Auth::id()
            && (int) ($session->metadata->item_id ?? 0) === (int) $item_id,
            403
        );

        if ($stripe->completePurchase($session)) {
            return redirect('/mypage?tab=buy');
        }

        if ($session->status === 'complete') {
            return redirect('/item/' . (int) $item_id)
                ->with('purchase_error', '売り切れのため購入できませんでした（テストモードのため請求はありません）');
        }

        return redirect('/purchase/' . (int) $item_id);
    }
}
