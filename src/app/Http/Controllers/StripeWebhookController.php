<?php

namespace App\Http\Controllers;

use App\Services\StripeCheckout;
use Illuminate\Http\Request;
use Stripe\Exception\SignatureVerificationException;
use UnexpectedValueException;

class StripeWebhookController extends Controller
{
    // Stripeからの通知。署名を確認できたものだけを処理する
    public function handle(Request $request, StripeCheckout $stripe)
    {
        abort_unless($stripe->webhookReady(), 404);

        try {
            $event = $stripe->constructEvent($request->getContent(), (string) $request->header('Stripe-Signature'));
        } catch (SignatureVerificationException | UnexpectedValueException $e) {
            return response('', 400);
        }

        // コンビニ払いは決済画面からアプリに戻らないため、この通知で購入完了にする
        if ($event->type === 'checkout.session.completed') {
            $stripe->completePurchase($event->data->object);
        }

        return response('', 200);
    }
}
