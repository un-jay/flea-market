{{-- 一覧に並べる商品。$href: リンク先、$showSold: 売り切れの表示をするか、$count: 未読の数、$buyer: 購入希望者の名前 --}}
@php($sold = ($showSold ?? true) && $item->is_sold)
<a @class(['item-card', 'is-sold' => $sold]) href="{{ $href }}">
    <span class="item-card__img">
        <img src="{{ asset($item->item_image) }}" alt="">
        @if ($sold)
            <span class="fuda fuda--sold">Sold</span>
        @else
            <span @class(['fuda', 'fuda--long' => $item->price >= 1000000])>{{ number_format($item->price) }}<span class="fuda__yen">円</span></span>
        @endif
        @if (!empty($count))
            <label class="label__notification-count">{{ $count }}</label>
        @endif
    </span>
    <span class="item-card__text">
        <span class="item-card__name">{{ $item->item_name }}@isset($buyer)<span class="item-card__buyer">（{{ $buyer }}）</span>@endisset</span>
        <span class="item-card__sub">{{ $sold ? number_format($item->price) . '円' : $item->brand_name }}</span>
    </span>
</a>
