// 画像が読み込めないときは「No Image」の画像に置き換える。
// 読み込みの失敗を取りこぼさないように、<head>内で読み込むこと。
document.addEventListener('error', (event) => {
    const img = event.target;
    // 置き換え後の画像も読めない場合に繰り返さないようにする
    if (img.tagName !== 'IMG' || img.dataset.fallback) {
        return;
    }
    img.dataset.fallback = '1';
    img.src = '/images/no-image.svg';
}, true); // imgのerrorは親に伝わらないため、キャプチャの段階で受け取る
