<!DOCTYPE html>
<html lang="ja">

<head>
    @include('partials.head', ['title' => '購入手続き', 'css' => 'purchase'])
</head>

<body>
    @include('partials.header', ['page' => 'purchase'])

    <main class="container">
        <h1 class="page-ttl">購入手続き</h1>
        <form id="purchase-form" class="purchase" action="/purchase/{{$item->id}}/create" method="post">
            @csrf
            <div class="purchase__main">
                <div class="panel purchase__item">
                    <img src="{{ asset($item->item_image) }}" alt="">
                    <div>
                        <p class="purchase__name">{{ $item->item_name }}</p>
                        <p class="price"><span class="price__num">{{ number_format($item->price) }}</span><span class="price__yen">円</span></p>
                    </div>
                </div>
                <fieldset class="panel">
                    <legend class="visually-hidden">支払い方法</legend>
                    <h2 aria-hidden="true">支払い方法</h2>
                    <div class="payments">
                        <label @class(['payment', 'is-disabled' => $konbiniReason])><input type="radio" name="payment_method" value="1" @disabled($konbiniReason)>コンビニ支払い</label>
                        <label @class(['payment', 'is-disabled' => $cardReason])><input type="radio" name="payment_method" value="2" @disabled($cardReason)>カード支払い</label>
                    </div>
                    @if ($konbiniReason)
                        <p class="purchase__note">コンビニ支払い：{{ $konbiniReason }}</p>
                    @endif
                    @if ($cardReason)
                        <p class="purchase__note">カード支払い：{{ $cardReason }}</p>
                    @endif
                    <div class="form-item__error">
                        @error('payment_method')
                            {{ $message }}
                        @enderror
                    </div>
                </fieldset>
                <div class="panel">
                    <div class="purchase__head">
                        <h2>配送先</h2>
                        <a href="/purchase/address/{{$item->id}}">変更する</a>
                    </div>
                    @if (isset($user->postal_code) && isset($user->address))
                        <p>〒{{ $user->postal_code }}</p>
                        <p>{{ $user->address }}@isset($user->building)&emsp;{{ $user->building }}@endisset</p>
                        <input type="hidden" name="shipping_postal_code" value="{{ $user->postal_code }}">
                        <input type="hidden" name="shipping_address" value="{{ $user->address }}">
                        @isset($user->building)
                            <input type="hidden" name="shipping_building" value="{{ $user->building }}">
                        @endisset
                    @else
                        <p>配送先住所が登録されていません</p>
                        <p>購入前に配送先住所を登録してください</p>
                    @endif
                    <div class="form-item__error">
                        @error('shipping_postal_code')
                            {{ $message }}
                        @enderror
                    </div>
                    <div class="form-item__error">
                        @error('shipping_address')
                            {{ $message }}
                        @enderror
                    </div>
                </div>
            </div>
            <div class="panel purchase__summary">
                <dl>
                    <dt>商品代金</dt>
                    <dd class="price price--large"><span class="price__num">{{ number_format($item->price) }}</span><span class="price__yen">円</span></dd>
                    <dt>支払い方法</dt>
                    <dd id="selected__payment-method" aria-live="polite">未選択</dd>
                </dl>
                <button class="btn btn--buy form__btn-submit" type="submit">購入する</button>
                <div class="demo-notice">
                    @if ($stripeEnabled)
                        <p><strong>このサイトはデモです。実際の請求は発生しません。</strong></p>
                        <p>決済はStripeのテストモードです。実在のカード番号や個人情報は入力しないでください。</p>
                        <p>カード支払い：テスト用カード番号 4242 4242 4242 4242（有効期限は未来の年月、セキュリティコードは任意の3桁）を使ってください。</p>
                        <p>コンビニ支払い：支払い番号の画面が出た時点で購入完了になります。実際に支払う必要はありません。確認後はブラウザの戻る操作などでこのサイトに戻ってください。</p>
                    @else
                        <p><strong>このサイトはデモです。決済は行われず、実際の請求は発生しません。</strong></p>
                    @endif
                </div>
            </div>
        </form>
    </main>

    <script>
        /*========================================
        選んだ支払い方法を、確認欄にすぐ表示する
        ========================================*/
        const paymentInputs = document.querySelectorAll('input[name="payment_method"]');
        const selectedPaymentMethod = document.getElementById('selected__payment-method');
        const showPaymentMethod = () => {
            const checked = document.querySelector('input[name="payment_method"]:checked');
            selectedPaymentMethod.textContent = checked ? checked.parentElement.textContent.trim() : '未選択';
        };
        paymentInputs.forEach(input => input.addEventListener('change', showPaymentMethod));

        /*========================================
        二重送信防止
        ボタン連打やダブルタップで購入リクエストが複数飛ぶと、
        同じ商品に対して購入レコードが重複作成されてしまうため、
        送信時にボタンを無効化してクライアント側でも抑止する
        （サーバー側の対策はPurchaseController::create()を参照）
        ========================================*/
        const purchaseForm = document.getElementById('purchase-form');
        const purchaseSubmitButton = purchaseForm.querySelector('.form__btn-submit');
        purchaseForm.addEventListener('submit', () => {
            purchaseSubmitButton.disabled = true;
        });
        // 決済画面から「戻る」で戻った場合は、もう一度押せるようにする
        window.addEventListener('pageshow', () => {
            purchaseSubmitButton.disabled = false;
            showPaymentMethod();
        });
    </script>
</body>
</html>
