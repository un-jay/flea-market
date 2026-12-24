<!DOCTYPE html>
<html lang="ja">

<head>
    @include('partials.head', ['title' => 'マイページ', 'css' => 'mypage'])
</head>

<body>
    @include('partials.header', ['page' => 'mypage'])

    <main class="container">
        <div class="panel profile">
            @include('partials.avatar', ['image' => $user->profile_image, 'name' => $user->user_name])
            <div class="profile__body">
                <h1 class="profile__name">{{ $user->user_name }}</h1>
                @if ($hasRatings)
                    <div class="profile__rating" role="img" aria-label="評価は5点中{{ (int) $ratingScoreAverage }}点">
                        @foreach (range(1, 5) as $i)
                            @if ($i <= $ratingScoreAverage)
                                <img src="{{ asset('images/star_sharp_yellow.svg') }}" alt="">
                            @else
                                <img src="{{ asset('images/star_sharp_gray.svg') }}" alt="">
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>
            <a class="btn btn--line profile__edit" href="/mypage/profile">プロフィールを編集</a>
        </div>
        <nav class="tabs" aria-label="商品の表示">
            <a href="/mypage?tab=sell" @class(['is-current' => $isSellItem])>出品した商品</a>
            <a href="/mypage?tab=buy" @class(['is-current' => $isBuyItem])>購入した商品</a>
            <a href="/mypage?tab=trade" @class(['is-current' => $isTradeItem, 'has-count' => $chatNotificationCountSum > 0])>取引中の商品 <label>{{$chatNotificationCountSum}}</label></a>
        </nav>
        @forelse ($items as $item)
            @if ($loop->first)
                <div class="item-grid">
            @endif
            {{-- 購入済み・取引中の一覧では、売り切れではなく値段を出す --}}
            @include('partials.item-card', [
                'href' => $isTradeItem ? '/chat/' . $item->id . '?chat_id=' . $item->chat_id : '/item/' . $item->id,
                'showSold' => $isSellItem,
                'count' => request()->fullUrl() === url('/mypage?tab=trade') ? ($chatNotificationCounts[$item->chat_id] ?? 0) : 0,
                'buyer' => $isTradeItem && $items->where('id', $item->id)->count() > 1 ? ($buyerNames[$item->chat_buyer_id] ?? '') : null,
            ])
            @if ($loop->last)
                </div>
            @endif
        @empty
            <p class="empty">
                @if ($isBuyItem)
                    購入した商品がここに並びます
                @elseif ($isTradeItem)
                    取引中の商品がここに並びます
                @else
                    出品した商品がここに並びます
                @endif
            </p>
        @endforelse
    </main>
</body>
</html>
