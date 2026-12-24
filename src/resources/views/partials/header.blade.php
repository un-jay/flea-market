{{-- 全画面共通のヘッダー。$page: 今の画面(list / mypage / sell など)。スマートフォンでは下のメニューを使う --}}
@php
    $isList = $page === 'list';
    $onMyList = $isList && $isMyList;
@endphp
<header class="site-header">
    <a class="site-header__logo" href="/"><img src="{{ asset('images/logo.svg') }}?v=2" alt="meguri トップページへ" width="164" height="32"></a>
    <form action="/search" class="search-form" method="get" role="search">
        @if ($isList)
            <input type="hidden" name="is_mylist" value="{{ $isMyList }}">
        @endif
        <label class="search-form__box">
            @include('partials.icon', ['name' => 'search'])
            <input type="search" class="search-form__input" name="keyword" placeholder="なにをお探しですか？" aria-label="商品を検索" value="{{ $isList ? (old('keyword') ?? request()->keyword) : '' }}">
        </label>
    </form>
    <nav class="header-nav" aria-label="メニュー">
        @auth
            <form action="/logout" method="post">
                @csrf
                <button class="header-nav__link">ログアウト</button>
            </form>
        @else
            <a class="header-nav__link" href="/login">ログイン</a>
        @endauth
        <a class="header-nav__link" href="/mypage?tab=sell">マイページ</a>
        <a class="header-nav__sell" href="/sell">@include('partials.icon', ['name' => 'plus'])出品</a>
    </nav>
</header>
<nav class="bottom-nav" aria-label="メニュー">
    <a href="/" @class(['is-current' => $isList && !$onMyList])>@include('partials.icon', ['name' => 'home'])<span>おすすめ</span></a>
    <a href="/?tab=mylist" @class(['is-current' => $onMyList])>@include('partials.icon', ['name' => 'star'])<span>マイリスト</span></a>
    <a href="/sell" class="bottom-nav__sell">@include('partials.icon', ['name' => 'plus'])<span>出品</span></a>
    <a href="/mypage?tab=sell" @class(['is-current' => $page === 'mypage'])>@include('partials.icon', ['name' => 'user'])<span>マイページ</span></a>
    @auth
        <form action="/logout" method="post">
            @csrf
            <button>@include('partials.icon', ['name' => 'logout'])<span>ログアウト</span></button>
        </form>
    @else
        <a href="/login">@include('partials.icon', ['name' => 'login'])<span>ログイン</span></a>
    @endauth
</nav>
