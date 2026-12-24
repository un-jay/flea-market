<!DOCTYPE html>
<html lang="ja">

<head>
    @include('partials.head', ['title' => 'ログイン'])
</head>

<body class="no-menu">
    <header class="site-header site-header--simple">
        <a class="site-header__logo" href="/"><img src="{{ asset('images/logo.svg') }}?v=2" alt="meguri トップページへ" width="164" height="32"></a>
    </header>

    <main class="container">
        <div class="panel form-panel">
            <h1 class="form-panel__ttl">ログイン</h1>
            <form action="/login" method="post">
                @csrf
                <div class="form-item">
                    <label class="form-item__ttl" for="email">メールアドレス</label>
                    <input type="text" class="form-item__input" id="email" name="email" value="{{ old('email') }}" inputmode="email" autocomplete="username">
                    <div class="form-item__error">
                        @error('email')
                            {{ $message }}
                        @enderror
                    </div>
                </div>
                <div class="form-item">
                    <label class="form-item__ttl" for="password">パスワード</label>
                    <input type="password" class="form-item__input" id="password" name="password" value="{{ old('password') }}" autocomplete="current-password">
                    <div class="form-item__error">
                        @error('password')
                            {{ $message }}
                        @enderror
                    </div>
                </div>
                <button class="btn form__btn-submit" type="submit">ログインする</button>
            </form>
            <p class="form-panel__link"><a href="/register">会員登録はこちら</a></p>
        </div>
    </main>
</body>
</html>
