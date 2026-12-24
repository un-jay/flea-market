{{-- 利用者の画像。未登録なら名前の1文字目を出す --}}
@if (!empty($image))
    <img class="avatar" src="{{ asset($image) }}" alt="">
@else
    <span class="avatar profile-img__unset" aria-hidden="true">{{ mb_substr($name, 0, 1) }}</span>
@endif
