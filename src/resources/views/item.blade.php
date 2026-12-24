<!DOCTYPE html>
<html lang="ja">

<head>
    @include('partials.head', ['title' => $item->item_name, 'css' => 'item'])
</head>

<body>
    @include('partials.header', ['page' => 'item'])

    <main class="container item">
        <div class="panel item__img">
            <img src="{{ asset($item->item_image) }}" alt="{{ $item->item_name }}">
        </div>
        <div class="panel item__info">
            <p class="item__brand">{{ $item->brand_name }}</p>
            <h1 class="item__name">{{ $item->item_name }}</h1>
            <div class="item__row">
                <p class="price price--large"><span class="price__num">{{ number_format($item->price) }}</span><span class="price__yen">円</span><span class="price__tax">税込</span></p>
                <div class="item__counts">
                    @if (!$is_like)
                        <form action="/item/{{$item->id}}/like/store" method="post">
                            @csrf
                            <button class="count-chip" type="submit" aria-label="いいねする（{{ count($likes) }}件）">
                                <img src="{{ asset('images/star.svg') }}" alt="">{{ count($likes) }}
                            </button>
                        </form>
                    @else
                        <form action="/item/{{$item->id}}/like/destroy" method="post">
                            @csrf
                            <button class="count-chip" type="submit" aria-label="いいねを取り消す（{{ count($likes) }}件）">
                                <img src="{{ asset('images/star-fill.svg') }}" alt="">{{ count($likes) }}
                            </button>
                        </form>
                    @endif
                    <a class="count-chip" href="#comments" aria-label="コメントを見る（{{ count($commentUsers) }}件）">
                        @if (!$is_comment)
                            <img src="{{ asset('images/comment.svg') }}" alt="">
                        @else
                            <img src="{{ asset('images/comment-fill.svg') }}" alt="">
                        @endif
                        {{ count($commentUsers) }}
                    </a>
                </div>
            </div>
            @if (session('purchase_error'))
                <p class="form-item__error">{{ session('purchase_error') }}</p>
            @endif
            <div class="item__actions">
                @if ($item->is_sold)
                    <p class="item__sold">この商品は売り切れました</p>
                @elseif (!$isSeller)
                    <a class="btn btn--buy" href="/purchase/{{$item->id}}">購入手続きへ</a>
                @endif
                @if (!$isSeller)
                    {{-- チャットの作成はCSRF確認のあるPOSTで行う(リンクを開くだけでは作られない) --}}
                    <form action="/chat/{{$item->id}}/start" method="post">
                        @csrf
                        <button type="submit" class="btn btn--line">取引チャットはこちらへ</button>
                    </form>
                @elseif ($hasSellerChats)
                    <a class="btn btn--line" href="/chat/{{$item->id}}">取引チャットはこちらへ</a>
                @endif
            </div>
            <h2>商品説明</h2>
            <p class="item__description">{!! nl2br(htmlspecialchars($item->description)) !!}</p>
            <h2>商品情報</h2>
            <dl class="item__data">
                <dt>カテゴリー</dt>
                <dd>
                    @foreach ($categoryNames as $categoryName)
                        <span class="chip">{{ $categoryName }}</span>
                    @endforeach
                </dd>
                <dt>商品の状態</dt>
                <dd>{{ [1 => '良好', 2 => '目立った傷や汚れなし', 3 => 'やや傷や汚れあり', 4 => '状態が悪い'][$item->status] ?? 'その他' }}</dd>
            </dl>
            @if ($isSeller)
                <div class="item__delete">
                    @if ($deleteBlockedReason === null)
                        <form action="/item/{{$item->id}}/delete" method="post"
                            onsubmit="return confirm('この商品を削除しますか？削除すると元に戻せません。')">
                            @csrf
                            <button type="submit" class="item__delete-btn">この商品を削除する</button>
                        </form>
                    @else
                        <p>{{ $deleteBlockedReason }}</p>
                    @endif
                </div>
            @endif
        </div>
        <section class="panel item__comments" id="comments">
            <h2>コメント（{{ count($commentUsers) }}）</h2>
            @foreach ($commentUsers as $commentUser)
                <div @class(['message', 'is-mine' => $isMyCommentList[$commentUser['user_id']]])>
                    @include('partials.avatar', ['image' => $commentUser['profile_image'], 'name' => $commentUser['user_name']])
                    <div class="message__body">
                        <p class="message__name">{{ $commentUser['user_name'] }}</p>
                        <p class="message__text">{!! nl2br(htmlspecialchars($commentUser['content'])) !!}</p>
                    </div>
                </div>
            @endforeach
            <form id="comment-form" action="/item/{{$item->id}}/comment" method="post">
                @csrf
                <div class="form-item">
                    <label class="form-item__ttl" for="content">商品へのコメント</label>
                    <textarea class="form-item__input" id="content" name="content" rows="4">{{ old('content') }}</textarea>
                    <div class="form-item__error">
                        @error('content')
                            {{ $message }}
                        @enderror
                    </div>
                </div>
                <button class="btn form__btn-submit" type="submit">コメントを送信する</button>
            </form>
        </section>
    </main>

    <script>
        /*========================================
        コメント投稿フォームの二重送信防止（仕様書には無い対応）
        連打で同じコメントが複数投稿されてしまうのを防ぐため、
        送信時にボタンを無効化する
        ========================================*/
        document.addEventListener('DOMContentLoaded', function () {
            const commentForm = document.getElementById('comment-form');
            if (commentForm) {
                commentForm.addEventListener('submit', () => {
                    commentForm.querySelector('.form__btn-submit').disabled = true;
                });
            }
        });
    </script>
</body>
</html>
