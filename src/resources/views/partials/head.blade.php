{{-- 全画面共通の<head>。$title: 画面名、$css: 画面ごとのCSS(なくてもよい) --}}
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#0d3b36">
<title>{{ $title }} | meguri（めぐり）</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=M+PLUS+Rounded+1c:wght@900&family=Zen+Maru+Gothic:wght@500;700;900&display=swap">
{{-- 更新日時を付けて、直したあとに前のCSSがブラウザに残らないようにする --}}
@foreach (array_filter(['sanitize', 'common', $css ?? null]) as $file)
<link rel="stylesheet" href="{{ asset("css/$file.css") }}?v={{ filemtime(public_path("css/$file.css")) }}">
@endforeach
<script src="{{ asset('js/image-fallback.js') }}"></script>
