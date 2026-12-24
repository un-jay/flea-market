<!DOCTYPE html>
<html lang="ja">

<head>
    @include('partials.head', ['title' => '商品の出品', 'css' => 'sell'])
</head>

<body>
    @include('partials.header', ['page' => 'sell'])

    <main class="container">
        <h1 class="page-ttl">商品の出品</h1>
        <form id="sell-form" class="sell-form" action="/sell/create" method="post" enctype="multipart/form-data">
            @csrf
            <div class="panel sell-form__img">
                <h2>商品画像</h2>
                <div class="img-drop" id="preview">
                    <label class="btn btn--line file-btn">
                        画像を選択する
                        <input type="file" id="item_img" class="visually-hidden" name="item_image">
                    </label>
                </div>
                <div class="form-item__error">
                    @error('item_image')
                        {{ $message }}
                    @enderror
                </div>
            </div>
            <div class="panel sell-form__fields">
                <h2>商品の詳細</h2>
                <fieldset class="form-item">
                    <legend class="form-item__ttl">カテゴリー</legend>
                    <div class="choices">
                        @foreach ($categories as $category)
                            <label class="choice"><input type="checkbox" name="categories[]" value="{{ $category->id }}" @checked(in_array($category->id, (array) old('categories', [])))><span>{{ $category->category_name }}</span></label>
                        @endforeach
                    </div>
                    <div class="form-item__error">
                        {{ $errors->first('categories') ?: $errors->first('categories.*') }}
                    </div>
                </fieldset>
                <fieldset class="form-item">
                    <legend class="form-item__ttl">ブランド名（任意）</legend>
                    <div class="choices">
                        <label class="choice"><input type="radio" name="brand_name" value=""><span>指定しない</span></label>
                        @foreach (['PASOMIRU', 'HOHOBENI', 'DATAKURA', 'みほん農園', 'TOKINOWA', 'MIYABINE', 'NUKUMO', 'TOKOTEKU', 'IKARIDO', 'KORIMAME'] as $brand)
                            <label class="choice"><input type="radio" name="brand_name" value="{{ $brand }}" @checked(old('brand_name') === $brand)><span>{{ $brand }}</span></label>
                        @endforeach
                    </div>
                    <div class="form-item__error">
                        @error('brand_name')
                            {{ $message }}
                        @enderror
                    </div>
                </fieldset>
                <fieldset class="form-item">
                    <legend class="form-item__ttl">商品の状態</legend>
                    <div class="choices">
                        <label class="choice"><input type="radio" name="status" value="1" @checked((string) old('status') === '1')><span>良好</span></label>
                        <label class="choice"><input type="radio" name="status" value="2" @checked((string) old('status') === '2')><span>目立った傷や汚れなし</span></label>
                        <label class="choice"><input type="radio" name="status" value="3" @checked((string) old('status') === '3')><span>やや傷や汚れあり</span></label>
                        <label class="choice"><input type="radio" name="status" value="4" @checked((string) old('status') === '4')><span>状態が悪い</span></label>
                    </div>
                    <div class="form-item__error">
                        @error('status')
                            {{ $message }}
                        @enderror
                    </div>
                </fieldset>
                <h2>商品名と説明</h2>
                <div class="form-item">
                    <label class="form-item__ttl" for="item_name">商品名</label>
                    <input type="text" class="form-item__input" id="item_name" name="item_name" value="{{ old('item_name') }}">
                    <div class="form-item__error">
                        @error('item_name')
                            {{ $message }}
                        @enderror
                    </div>
                </div>
                <div class="form-item">
                    <label class="form-item__ttl" for="description">商品説明</label>
                    <textarea class="form-item__input" id="description" name="description" rows="5">{{ old('description') }}</textarea>
                    <div class="form-item__error">
                        @error('description')
                            {{ $message }}
                        @enderror
                    </div>
                </div>
                <div class="form-item">
                    <label class="form-item__ttl" for="price">販売価格</label>
                    <div class="price-input">
                        <input type="text" inputmode="numeric" class="form-item__input" id="price" name="price" value="{{ old('price') }}"><span>円</span>
                    </div>
                    <div class="form-item__error">
                        @error('price')
                            {{ $message }}
                        @enderror
                    </div>
                </div>
                <button class="btn form__btn-submit" type="submit">出品する</button>
            </div>
        </form>
    </main>

    <script>
        /*========================================
        画像のプレビュー表示
        ========================================*/
        // <input>でファイルが選択されたときの処理
        const fileInput = document.getElementById('item_img');
        // ファイル選択時に呼び出す関数
        fileInput.addEventListener('change', () => {
            const files = fileInput.files;
            if (0 < files.length) {
                previewFile(files[0]);
            }
        });
        // ファイル選択時にプレビュー画像を表示する処理
        function previewFile(file) {
            // プレビュー画像を追加する要素
            const preview = document.getElementById('preview');
            // プレビュー画像がすでにある場合は削除（innerHTMLを使わない）
            const existingImg = preview.querySelector('img');
            if (existingImg) {
                existingImg.remove();
            }
            // FileReaderオブジェクトを作成
            const reader = new FileReader();
            // ファイルが読み込まれたときに実行する
            reader.onload = function (e) {
                const imageUrl = e.target.result; // 画像のURLはevent.target.resultで呼び出せる
                const img = document.createElement("img"); // img要素を作成
                img.src = imageUrl; // 画像のURLをimg要素にセット
                preview.appendChild(img); // #previewの中に追加
                // preview.style.border = 'none'; // 画像が表示されたらborderを消す
                // 画像をクリックすると再度ファイル選択ダイアログを開く
                img.addEventListener('click', () => {
                    fileInput.click();
                });
            }
            // いざファイルを読み込む
            reader.readAsDataURL(file);
        }

        /*========================================
        出品フォームの二重送信防止（仕様書には無い対応）
        連打で同じ商品が複数出品されてしまうのを防ぐため、
        送信時にボタンを無効化する
        ========================================*/
        const sellForm = document.getElementById('sell-form');
        sellForm.addEventListener('submit', () => {
            sellForm.querySelector('.form__btn-submit').disabled = true;
        });
    </script>

</body>
</html>

