<!DOCTYPE html>
<html lang="ja">

<head>
    @include('partials.head', ['title' => '住所の変更'])
</head>

<body>
    @include('partials.header', ['page' => 'address'])

    <main class="container">
        <div class="panel form-panel">
            <h1 class="form-panel__ttl">住所の変更</h1>
            <form action="/purchase/address/{{$item_id}}/upload" method="post">
                @csrf
                <div class="form-item">
                    <label class="form-item__ttl" for="postal_code">郵便番号</label>
                    <input type="text" class="form-item__input" id="postal_code" name="postal_code" value="{{ old('postal_code', $user->postal_code) }}">
                    <div class="form-item__error">
                        @error('postal_code')
                            {{ $message }}
                        @enderror
                    </div>
                </div>
                <div class="form-item">
                    <label class="form-item__ttl" for="address">住所</label>
                    <input type="text" class="form-item__input" id="address" name="address" value="{{ old('address', $user->address) }}">
                    <div class="form-item__error">
                        @error('address')
                            {{ $message }}
                        @enderror
                    </div>
                </div>
                <div class="form-item">
                    <label class="form-item__ttl" for="building">建物名</label>
                    <input type="text" class="form-item__input" id="building" name="building" value="{{ old('building', $user->building) }}">
                    <div class="form-item__error">
                        @error('building')
                            {{ $message }}
                        @enderror
                    </div>
                </div>
                <button class="btn form__btn-submit" type="submit">更新する</button>
            </form>
        </div>
    </main>
</body>
</html>
