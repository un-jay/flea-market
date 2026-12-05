<?php

namespace App\Services;

use App\Models\Purchase;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Stripe\Checkout\Session;
use Stripe\Event;
use Stripe\StripeClient;
use Stripe\Webhook;

class StripeCheckout
{
    // purchases.payment_method の値
    const KONBINI = '1';
    const CARD = '2';

    // Stripeが受け付ける金額(円)
    const CARD_MIN = 50;
    const KONBINI_MIN = 120;
    const KONBINI_MAX = 300000;

    // キーが未設定の場合は、決済画面を挟まずに購入を完了する
    public function isEnabled(): bool
    {
        return (string) config('services.stripe.secret') !== '';
    }

    // 公開デモで実際の請求が起きないように、テスト用のキーだけを受け付ける
    public function usesTestKey(): bool
    {
        return Str::startsWith((string) config('services.stripe.secret'), ['sk_test_', 'rk_test_']);
    }

    public function webhookReady(): bool
    {
        return $this->usesTestKey() && (string) config('services.stripe.webhook_secret') !== '';
    }

    // 支払い方法が選べない理由(選べる場合はnull)
    public function unavailableReason(string $method, int $price): ?string
    {
        if (!$this->isEnabled()) {
            return null;
        }
        if ($method === self::KONBINI) {
            // コンビニ払いはStripeからの通知でしか購入完了にできない
            if (!$this->webhookReady()) {
                return '準備中のため利用できません';
            }
            if ($price < self::KONBINI_MIN || $price > self::KONBINI_MAX) {
                return '120円〜30万円の商品で利用できます';
            }

            return null;
        }

        return $price < self::CARD_MIN ? '50円以上の商品で利用できます' : null;
    }

    public function createSession($item, int $userId, string $method): Session
    {
        // 配送先やメールアドレスはStripeに渡さない
        return $this->client()->checkout->sessions->create([
            'mode' => 'payment',
            'locale' => 'ja',
            'payment_method_types' => [$method === self::KONBINI ? 'konbini' : 'card'],
            'line_items' => [[
                'price_data' => [
                    'currency' => 'jpy',
                    'unit_amount' => $item->price,
                    'product_data' => ['name' => Str::limit($item->item_name, 200)],
                ],
                'quantity' => 1,
            ]],
            'metadata' => [
                'user_id' => $userId,
                'item_id' => $item->id,
                'payment_method' => $method,
                // 通知は同じStripeアカウントの全ての送信先に届くため、どのサイトで作った決済かを残す
                'site' => request()->getHost(),
            ],
            'success_url' => url("/purchase/{$item->id}/success") . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => url("/purchase/{$item->id}"),
        ]);
    }

    public function retrieveSession(string $sessionId): Session
    {
        return $this->client()->checkout->sessions->retrieve($sessionId);
    }

    public function constructEvent(string $payload, string $signature): Event
    {
        return Webhook::constructEvent($payload, $signature, (string) config('services.stripe.webhook_secret'));
    }

    // 決済画面から戻るまで配送先をサーバー側に保管する
    public function rememberShipping(string $sessionId, array $data): void
    {
        Cache::put($this->shippingKey($sessionId), [
            'shipping_postal_code' => $data['shipping_postal_code'],
            'shipping_address' => $data['shipping_address'],
            'shipping_building' => $data['shipping_building'] ?? null,
        ], now()->addDays(2));
    }

    // 支払いが済んだ(コンビニ払いは支払い番号が発行された)決済を、購入として記録する
    public function completePurchase(Session $session): bool
    {
        $userId = (int) ($session->metadata->user_id ?? 0);
        $itemId = (int) ($session->metadata->item_id ?? 0);
        $method = (string) ($session->metadata->payment_method ?? '');

        $isFinished = $session->status === 'complete'
            && ($method === self::KONBINI || ($method === self::CARD && $session->payment_status === 'paid'));
        // 別の環境(ローカルなど)で作った決済は、IDが同じでも別の商品なので記録しない
        $isThisSite = (string) ($session->metadata->site ?? '') === request()->getHost();
        $user = User::find($userId);
        if (!$isFinished || !$isThisSite || $user === null) {
            return false;
        }

        // 保管した配送先が消えていた場合(再起動など)は、登録住所を使う
        $shipping = Cache::get($this->shippingKey($session->id)) ?? [
            'shipping_postal_code' => (string) $user->postal_code,
            'shipping_address' => (string) $user->address,
            'shipping_building' => $user->building,
        ];

        return Purchase::complete($user->id, $itemId, $shipping + ['payment_method' => $method]);
    }

    private function shippingKey(string $sessionId): string
    {
        return 'stripe_shipping:' . $sessionId;
    }

    private function client(): StripeClient
    {
        return new StripeClient((string) config('services.stripe.secret'));
    }
}
