# flea-market

Laravel製フリマアプリ。プログラミングスクールの卒業課題として制作した、副業応募用ポートフォリオ。
アプリ名は meguri（めぐり）。ロゴは `src/public/images/logo.svg`（白い線だけ。深緑のヘッダーに置く。文字はフォントに
依存しないよう図形で描いている）、タブのアイコンは `src/public/favicon.ico`。

ポートフォリオREADMEの書き方・秘匿情報の扱い等の共通方針は `~/.claude/CLAUDE.md` を参照。

## 構成
- `src/` — Laravelアプリ本体（PHP 8.2 / Laravel 9.52.18）
- ローカル開発：`docker-compose.yml` + `docker/php/Dockerfile`（nginx + PHP-FPM + MySQL 8.0.26）
- 本番デプロイ：ルート `Dockerfile`（Apache + PHP単一コンテナ）を [Render](https://render.com) でビルド、
  DBは [Neon](https://neon.tech)（PostgreSQL）
  - ローカルと本番のDockerfileは別物。ローカル用は触らずに本番用を追加する方針で対応済み。
  - 起動時の処理（設定キャッシュ生成 / `migrate --force` / `storage:link`）は
    `docker/render/entrypoint.sh` に集約。
- 本番用の環境変数一覧は `src/.env.production.example`（値は空のテンプレート、実際の値はRenderの管理画面で入力）

## DB
- ローカル：MySQL（`DB_CONNECTION=mysql` がデフォルト）
- 本番：PostgreSQL（Neon）。`config/database.php` のpgsql接続で `sslmode` をデフォルト `require` にしている
  （Neonの必須要件、`DB_SSLMODE` で上書き可）。
- マイグレーションはMySQL固有記法（ENUM等）を使っていないことを確認済み。今後マイグレーションを
  追加する際もPostgreSQL互換の書き方（Laravel標準のSchema Builder）を使うこと。

## 既知の制約（READMEにも記載済み）
- Renderの無料プランはファイルシステムが永続化されないため、アップロードした商品画像等は
  再起動・再デプロイのたびに消える可能性がある。
- 本番のメールは `MAIL_MAILER=log`。実際の送信はしていない（会員登録のメール認証は動かない）。

## 決済（Stripe）
- 案件シートFN023の応用要件（赤字）「購入するを押すとStripeの決済画面に接続」を実装。
  `app/Services/StripeCheckout.php`。公開デモのためテスト用キー（`sk_test_`/`rk_test_`）以外は拒否する。
- 環境変数は `STRIPE_SECRET` と `STRIPE_WEBHOOK_SECRET`。値はユーザーが `.env` とRenderに直接入力する。
  `STRIPE_SECRET` 未設定なら決済画面なしで購入完了（テストは `tests/TestCase.php` で常に未設定にする）。
- コンビニ払いは決済後にアプリへ戻らないため、`POST /stripe/webhook` の通知で購入完了にする。
- ローカルと本番は同じStripeテスト環境を使うので、通知はローカルの決済分も本番に届く。決済のmetadata `site` が
  自分のホストと違うものは記録しない。ローカルの `STRIPE_WEBHOOK_SECRET` は、Stripe CLIを使うとき以外は空にする。

## テスト
- `src/tests/Feature/` に案件シートのテストケース一覧（全15項目）・機能要件FN001〜FN016
  （取引チャット・評価）に基づくFeatureテストと、不具合・セキュリティ修正の回帰テストを整備済み
  （計130件）。
- 実行は `docker-compose exec -u www-data php php artisan test`。rootで実行すると
  `storage/` 配下（ログや変換済みビュー）がrootの持ち物になり、画面やテストが
  Permission deniedになる。
- `phpunit.xml` はSQLite（インメモリ）を使う設定にしてある。ローカルMySQL開発用DBには接続しない
  （RefreshDatabaseで開発データが消えるのを防ぐため）。
- `docker/php/Dockerfile` にテスト用の `pdo_sqlite`・`gd`（`UploadedFile::fake()->image()`用）拡張を
  追加済み。ローカルの通常動作（pdo_mysql）には影響しない。
- `UserFactory`/`ItemFactory` は実際のスキーマ（`user_name`列など）に合わせてある。

## 画面幅
- 案件シートが求めるレスポンシブ対応はPC（1400〜1540px）とタブレット（768〜850px）。
  スマホ幅は767px以下。どの幅も同じデザインなので、直したらPC・タブレット・スマホの3つで確かめる。
- 案件シートのFigmaのデザインからは、2026-12に独自のデザインへ作り直した。機能・URL・入力項目は変えていない。

## デザイン
- 色と文字は `src/public/css/common.css` の先頭の変数を使う。朱色（`--shu`）は値段と購入のボタンだけ、
  それ以外のボタンは深緑。
- 値段は「4,000円」と書く。一覧に並べる値札（`.fuda`）は M PLUS Rounded 1c の極太、1つの商品を見せる画面
  （詳細・購入・取引チャット）の値段（`.price`）は Zen Maru Gothic の中太。
- 文字はGoogle Fontsから読み込む。読み込めないときは端末の丸ゴシックなどになる。
- 画面の共通部分は `src/resources/views/partials/`（head、ヘッダーとメニュー、商品カード、利用者の画像、アイコン）。
  スマホではヘッダーのメニューの代わりに、画面の下のメニューを出す。

## 注意
- ダミー商品の写真は `src/public/images/items/`。出典と利用条件は `docs/image-credits.md`。写真を替えるときは、
  再配布できる利用条件を確かめて一覧も更新する（スクール教材の画像は使わない）。
- `docker/mysql/data` はローカルMySQLの実データなので `.gitignore` で除外済み。今後もコミットしないこと。
- `.env` はコミットしない（`src/.gitignore` で除外済み）。秘匿情報はハードコーディングしない。
- WSLから `docker compose` が使える（2026-12-06に確認）。テストはClaude側でも
  `docker compose exec -T -u www-data php php artisan test` で実行できる（`artisan tinker` は
  `-e HOME=/tmp` も付ける）。WSL本体のPHPにはDB拡張が無いので、必ずコンテナの中で実行する。
  使えないときは、ユーザー側で実行してもらう。
- git運用は「featureブランチを切る→コミット→push→PR文案を提示→ユーザーがGitHub上でマージ・
  ブランチ削除→ローカルでmainをfast-forward同期→次の作業」を1サイクルとして繰り返している。
