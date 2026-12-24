<!DOCTYPE html>
<html lang="ja">

<head>
    @include('partials.head', ['title' => 'プロフィール設定', 'css' => 'profile'])
</head>

<body>
    @include('partials.header', ['page' => 'mypage'])

    <main class="container">
        <div class="panel form-panel">
            <h1 class="form-panel__ttl">プロフィール設定</h1>
            <form action="/mypage/profile/upload" method="post" enctype="multipart/form-data">
                @csrf
                <div class="form-item profile-img">
                    <div class="profile-img__preview" id="preview"><span class="avatar" aria-hidden="true">{{ mb_substr($user->user_name, 0, 1) }}</span></div>
                    <div>
                        <label class="btn btn--line file-btn">
                            画像を選択する
                            <input type="file" id="profile_img" class="visually-hidden" name="profile_image">
                        </label>
                        <div class="form-item__error">
                            @error('profile_image')
                                {{ $message }}
                            @enderror
                        </div>
                    </div>
                </div>
                <div class="form-item">
                    <label class="form-item__ttl" for="user_name">ユーザ名</label>
                    <input type="text" class="form-item__input" id="user_name" name="user_name" value="{{ old('user_name', $user->user_name) }}">
                    <div class="form-item__error">
                        @error('user_name')
                            {{ $message }}
                        @enderror
                    </div>
                </div>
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

    <script>
        // ファイル選択時にプレビュー画像を表示する処理
        function previewFile(file) {
            // プレビュー画像を追加する要素
            const preview = document.getElementById('preview');
            // プレビュー要素をクリア
            preview.innerHTML = "";

            // FileReaderオブジェクトを作成
            const reader = new FileReader();

            // ファイルが読み込まれたときに実行する
            reader.onload = function (e) {
                const imageUrl = e.target.result; // 画像のURLはevent.target.resultで呼び出せる
                const img = document.createElement("img"); // img要素を作成
                img.src = imageUrl; // 画像のURLをimg要素にセット
                preview.appendChild(img); // #previewの中に追加
            }

            // いざファイルを読み込む
            reader.readAsDataURL(file);
        }

        // ファイル未選択時にDBに登録されているプレビュー画像を表示する処理
        function displayDefaultImage() {
            const preview = document.getElementById('preview');
            // プレビュー要素をクリア
            preview.innerHTML = "";

            const img = document.createElement("img");
            img.src = "{{ asset($user->profile_image) }}"; // デフォルトの画像URL
            preview.appendChild(img);
        }

        // <input>でファイルが選択されたときの処理
        const fileInput = document.getElementById('profile_img');
        // ファイル選択時に呼び出す関数
        fileInput.addEventListener('change', () => {
            const files = fileInput.files;
            if (0 < files.length) {
                previewFile(files[files.length-1]); // 1つ1つのファイルデータはfiles[i]で取得できる
            }
        });

        // 初期表示としてデフォルト画像を表示
        @isset($user->profile_image)
            document.addEventListener('DOMContentLoaded', displayDefaultImage);
        @endisset
    </script>

</body>
</html>
