<!DOCTYPE html>
<html lang="ja">

<head>
    @include('partials.head', ['title' => '取引チャット', 'css' => 'chat'])
</head>

<body>
    @include('partials.header', ['page' => 'chat'])

    <main class="container chat">
        <nav class="chat__side" aria-labelledby="chat-side-ttl">
            <p class="chat__side-ttl" id="chat-side-ttl">その他の取引</p>
            @foreach ($items as $item)
                <a href="/chat/{{$item->id}}?chat_id={{$item->chat_id}}" @class(['is-current' => (int) $item->chat_id === $thisChat->id])>
                    {{ $item->item_name }}
                    @if ($items->where('id', $item->id)->count() > 1)
                        （{{ $buyerNames[$item->chat_buyer_id] ?? '' }}）
                    @endif
                </a>
            @endforeach
        </nav>
        <div class="panel chat__main">
            <div class="chat__header">
                @include('partials.avatar', ['image' => $partner->profile_image, 'name' => $partner->user_name])
                <h1 class="chat__ttl">「{{ $partner->user_name }}」さんとの取引画面</h1>
                @if ($isBuyer || $thisChat->is_completed)
                    <button type="button" class="btn chat__complete" id="complete-button">取引完了する</button>
                    <div class="modal" id="complete-modal" role="dialog" aria-modal="true" aria-labelledby="modal-ttl">
                        <div class="modal__content" id="modal-content">
                            <p class="modal__ttl" id="modal-ttl">取引が完了しました。</p>
                            <form id="rating-form" action="/chat/{{$thisItem->id}}/complete" method="POST">
                                @csrf
                                <input type="hidden" name="chat_id" value="{{ $thisChat->id }}">
                                <div class="star-rating" role="group" aria-labelledby="rating-ttl">
                                    <p class="star-rating__ttl" id="rating-ttl">今回の取引はどうでしたか？</p>
                                    @foreach (range(1, 5) as $i)
                                        <button type="button" class="star" aria-label="{{ $i }}点" aria-pressed="false"><img src="{{ asset('images/star_sharp_gray.svg') }}" alt=""></button>
                                    @endforeach
                                </div>
                                <input type="hidden" name="score" id="rating" value="0">
                                <button class="btn form__btn-submit" type="submit">送信する</button>
                            </form>
                        </div>
                    </div>
                @endif
            </div>
            <div class="chat__item">
                <img src="{{ asset($thisItem->item_image) }}" alt="">
                <span>
                    <span class="chat__item-name">{{ $thisItem->item_name }}</span>
                    <span class="price"><span class="price__num">{{ number_format($thisItem->price) }}</span><span class="price__yen">円</span><span class="price__tax">税込</span></span>
                </span>
            </div>
            <div class="chat__messages">
                {{-- 編集でエラーになった場合は、そのメッセージの編集欄を開いたままにする --}}
                @php($editingMessageId = (int) old('message_id'))
                @foreach ($chatMessages as $chatMessage)
                    @if ($chatMessage->sender_id == $chatter->id)
                        <div class="message is-mine">
                            @include('partials.avatar', ['image' => $chatter->profile_image, 'name' => $chatter->user_name])
                            <div class="message__body">
                                <p class="message__name">{{ $chatter->user_name }}</p>
                                <div class="message__text" id="view-message-{{ $chatMessage->id }}" @if ($editingMessageId === $chatMessage->id) style="display: none;" @endif>
                                    @if ($chatMessage->image !== null)
                                        <img src="{{ $chatMessage->imageUrl() }}" alt="添付画像">
                                    @endif
                                    <div>{!! nl2br(htmlspecialchars($chatMessage->message)) !!}</div>
                                </div>
                                <div class="message__text" id="edit-form-{{ $chatMessage->id }}" @if ($editingMessageId !== $chatMessage->id) style="display: none;" @endif>
                                    @if ($chatMessage->image !== null)
                                        <img src="{{ $chatMessage->imageUrl() }}" alt="添付画像">
                                    @endif
                                    <form action="/chat/{{ $thisItem->id }}/update" method="post">
                                        @csrf
                                        <input type="hidden" name="chat_id" value="{{ $thisChat->id }}">
                                        <input type="hidden" name="message_id" value="{{ $chatMessage->id }}">
                                        @if ($editingMessageId === $chatMessage->id)
                                            @error('message')
                                                <div class="form-item__error">{{ $message }}</div>
                                            @enderror
                                        @endif
                                        <textarea class="form__textarea" name="message" rows="4" aria-label="メッセージを編集">{{ $editingMessageId === $chatMessage->id ? old('message') : $chatMessage->message }}</textarea>
                                        <div class="message__edit-btns">
                                            <button type="submit" class="text-btn">保存</button>
                                            <button type="button" class="text-btn" onclick="cancelEdit({{ $chatMessage->id }})">キャンセル</button>
                                        </div>
                                    </form>
                                </div>
                                <div class="message__control">
                                    <button type="button" onclick="showEditForm({{ $chatMessage->id }})" class="text-btn">編集</button>
                                    <form action="/chat/{{ $thisItem->id }}/delete" method="post">
                                        @csrf
                                        <input type="hidden" name="chat_id" value="{{ $thisChat->id }}">
                                        <input type="hidden" name="message_id" value="{{ $chatMessage->id }}">
                                        <button class="text-btn" type="submit">削除</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="message">
                            @include('partials.avatar', ['image' => $partner->profile_image, 'name' => $partner->user_name])
                            <div class="message__body">
                                <p class="message__name">{{ $partner->user_name }}</p>
                                <div class="message__text">
                                    @if ($chatMessage->image !== null)
                                        <img src="{{ $chatMessage->imageUrl() }}" alt="添付画像">
                                    @endif
                                    <div>{!! nl2br(htmlspecialchars($chatMessage->message)) !!}</div>
                                </div>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
            <div class="chat__create">
                {{-- エラーは入力欄の上に出す。編集中のエラーは該当メッセージの側に出す --}}
                @unless ($editingMessageId)
                    @error('message')
                        <div class="form-item__error">{{ $message }}</div>
                    @enderror
                @endunless
                @error('image')
                    <div class="form-item__error">{{ $message }}</div>
                @enderror
                @error('score')
                    <div class="form-item__error">{{ $message }}</div>
                @enderror
                <form action="/chat/{{ $thisItem->id }}/create" class="chat__form" method="post" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="chat_id" value="{{ $thisChat->id }}">
                    <textarea id="chatInput" class="form-item__input" name="message" rows="1" placeholder="取引メッセージを記入してください" aria-label="取引メッセージ">{{ $editingMessageId ? '' : old('message') }}</textarea>
                    <div class="chat__attach" id="preview">
                        <label class="btn btn--line file-btn" id="btn_add-figure">
                            画像を追加
                            <input type="file" id="item_img" class="visually-hidden" name="image">
                        </label>
                    </div>
                    <button class="chat__send form__btn-submit" type="submit" aria-label="送信する">
                        <img src="{{ asset('images/send_button.svg') }}" alt="">
                    </button>
                </form>
            </div>
        </div>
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
            const btnAddFigure = document.getElementById('btn_add-figure');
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
                img.style.cursor = 'pointer';
                preview.appendChild(img); // #previewの中に追加
                btnAddFigure.style.display = 'none'; // 画像が表示されたらborderを消す
                // 画像をクリックすると再度ファイル選択ダイアログを開く
                img.addEventListener('click', () => {
                    fileInput.click();
                });
            }
            // いざファイルを読み込む
            reader.readAsDataURL(file);
        }

        /*========================================
        編集フォーム切り替え
        ========================================*/
        function showEditForm(messageId) {
            const view = document.getElementById('view-message-' + messageId);
            const form = document.getElementById('edit-form-' + messageId);
            if (view && form) {
                view.style.display = 'none';
                form.style.display = 'block';
            }
        }

        function cancelEdit(messageId) {
            const view = document.getElementById('view-message-' + messageId);
            const form = document.getElementById('edit-form-' + messageId);
            if (view && form) {
                form.style.display = 'none';
                view.style.display = 'block';
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            // 編集でエラーになったメッセージが見える位置まで移動する
            const editingForm = document.getElementById('edit-form-{{ (int) old('message_id') }}');
            if (editingForm) {
                editingForm.scrollIntoView({ block: 'center' });
            }

            /*========================================
            取引完了モーダル
            ========================================*/
            const completeBtn = document.getElementById('complete-button');
            const completeModal = document.getElementById('complete-modal');
            const modalContent = document.getElementById('modal-content');
            const stars = document.querySelectorAll('.star');
            const ratingInput = document.getElementById('rating');

            if (completeBtn && completeModal && modalContent) {
                // モーダル表示
                completeBtn.addEventListener('click', () => {
                    completeModal.style.display = 'flex';
                    stars[0].focus();
                });

                // Escキーでも閉じる
                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape' && completeModal.style.display === 'flex') {
                        completeModal.style.display = 'none';
                        completeBtn.focus();
                    }
                });

                // モーダル外をクリックしたら閉じる
                completeModal.addEventListener('click', (event) => {
                    if (!modalContent.contains(event.target)) {
                        completeModal.style.display = 'none';
                    }
                });
            }

            // 星の評価処理
            stars.forEach((star, index) => {
                star.addEventListener('click', () => {
                    const rating = index + 1;
                    ratingInput.value = rating;

                    stars.forEach((s, i) => {
                        const icon = s.querySelector('img');
                        s.setAttribute('aria-pressed', String(i === index));
                        if (i < rating) {
                            icon.src = '{{ asset("images/star_sharp_yellow.svg") }}';
                        } else {
                            icon.src = '{{ asset("images/star_sharp_gray.svg") }}';
                        }
                    });
                });
            });

            /*========================================
            評価送信フォームの二重送信防止
            連打防止のため送信時にボタンを無効化する
            （サーバー側の対策はChatController::complete()を参照）
            ========================================*/
            const ratingForm = document.getElementById('rating-form');
            if (ratingForm) {
                ratingForm.addEventListener('submit', () => {
                    ratingForm.querySelector('.form__btn-submit').disabled = true;
                });
            }

            /*========================================
            入力情報保持
            ========================================*/
            const inputKey = 'chat_message_draft_{{ $thisChat->id ?? 'default' }}'; // 保存キー
            const inputField = document.getElementById('chatInput');

            // 入力内容を復元
            if (localStorage.getItem(inputKey)) {
                inputField.value = localStorage.getItem(inputKey);
            }

            // 入力が変更されるたびに保存
            inputField.addEventListener('input', () => {
                localStorage.setItem(inputKey, inputField.value);
            });

            // フォーム送信時に削除
            inputField.form.addEventListener('submit', () => {
                localStorage.removeItem(inputKey);
            });

            /*========================================
            チャット送信フォームの二重送信防止（仕様書には無い対応）
            連打で同じメッセージが複数送信されるのを防ぐため、
            送信時にボタンを無効化する。メッセージ内容の重複チェックは
            サーバー側では行わない（同じ内容を意図的に連投したい場合もあるため）
            ========================================*/
            inputField.form.addEventListener('submit', () => {
                inputField.form.querySelector('.form__btn-submit').disabled = true;
            });
        });
    </script>
</body>
</html>
