@php
    $keyword = request()->keyword;
    $hasKeyword = isset($keyword) && $keyword !== '';
    $query = $hasKeyword ? 'keyword=' . urlencode($keyword) : '';
@endphp
<!DOCTYPE html>
<html lang="ja">

<head>
    @include('partials.head', ['title' => $isMyList ? 'マイリスト' : '商品一覧'])
</head>

<body>
    @include('partials.header', ['page' => 'list'])

    <main class="container">
        <nav class="tabs" aria-label="商品の表示">
            <a href="/{{ $hasKeyword ? '?' . $query : '' }}" @class(['is-current' => !$isMyList])>おすすめ</a>
            <a href="/?tab=mylist{{ $hasKeyword ? '&' . $query : '' }}" @class(['is-current' => $isMyList])>マイリスト</a>
        </nav>
        @forelse ($items ?? [] as $item)
            @if ($loop->first)
                <div class="item-grid">
            @endif
            @include('partials.item-card', ['href' => '/item/' . $item->id])
            @if ($loop->last)
                </div>
            @endif
        @empty
            <p class="empty">
                @if ($isMyList && !Auth::check())
                    ログインすると、いいねした商品がここに並びます
                @elseif ($hasKeyword)
                    「{{ $keyword }}」に合う商品は見つかりませんでした
                @elseif ($isMyList)
                    いいねした商品がここに並びます
                @else
                    商品はまだありません
                @endif
            </p>
        @endforelse
    </main>
</body>
</html>
