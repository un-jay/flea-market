<!DOCTYPE html>
<html lang="ja">

<head>
    @include('partials.head', ['title' => '会員登録'])
</head>

<body class="no-menu">
    <header class="site-header site-header--simple">
        <a class="site-header__logo" href="/"><img src="{{ asset('images/logo.svg') }}?v=2" alt="meguri トップページへ" width="164" height="32"></a>
    </header>

    <main class="container">
        <div class="panel form-panel">
            <h1 class="form-panel__ttl">会員登録</h1>
            <form action="/register" method="post">
                @csrf
                <div class="form-item">
                    <label class="form-item__ttl" for="user_name">ユーザ名</label>
                    <input type="text" class="form-item__input" id="user_name" name="user_name" value="{{ old('user_name') }}">
                    <div class="form-item__error">
                        @error('user_name')
                            {{ $message }}
                        @enderror
                    </div>
                </div>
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
                    <input type="password" class="form-item__input" id="password" name="password" value="{{ old('password') }}" autocomplete="new-password">
                    <div class="form-item__error">
                        @error('password')
                            {{ $message }}
                        @enderror
                    </div>
                </div>
                <div class="form-item">
                    <label class="form-item__ttl" for="password_confirmation">確認用パスワード</label>
                    <input type="password" class="form-item__input" id="password_confirmation" name="password_confirmation" value="{{ old('password_confirmation') }}" autocomplete="new-password">
                    <div class="form-item__error">
                        @error('password_confirmation')
                            {{ $message }}
                        @enderror
                    </div>
                </div>
                <button class="btn form__btn-submit" type="submit">登録する</button>
            </form>
            <p class="form-panel__link"><a href="/login">ログインはこちら</a></p>
        </div>
    </main>
</body>
</html>
