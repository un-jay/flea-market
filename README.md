# meguri（めぐり） - フリマアプリ

物が次の持ち主へ巡る、という意味で名付けたLaravel製のフリマアプリです。プログラミングスクールの卒業課題として、要件定義から設計・実装、
Docker環境構築、本番環境へのデプロイまで一通り制作しました。

## ライブデモ

- URL：https://flea-market-hfk0.onrender.com
- ログインせずに商品一覧・検索・商品詳細は閲覧できます。
- 出品・購入・チャット等の機能を試す場合は、下記「ダミーデータ」のアカウントでログインしてください。
- **購入しても実際の請求は発生しません。** 決済はStripeのテストモードです（詳しくは「[決済（Stripeテストモード）](#決済stripeテストモード)」）。実在のカード番号や個人情報は入力しないでください。

## スクリーンショット

商品一覧は公開デモ、商品詳細と取引チャットはローカル環境の画面です（ユーザー名やメッセージは撮影用のサンプルです）。
深緑を基調に、値段と購入のボタンだけを朱色にして見つけやすくしています。
スマートフォンの幅では、メニューを画面の下に表示します。
商品写真の出典と利用条件は [`docs/image-credits.md`](docs/image-credits.md) にまとめています。

### 商品一覧

![商品一覧画面。商品の写真に朱色の値札が付き、売り切れの商品は写真が灰色になりSoldの札が付く](docs/images/item-list.jpg)

### 商品詳細

![商品詳細画面。左に商品の写真、右に価格、いいね数、コメント数、購入と取引チャットのボタン、商品の説明](docs/images/item-detail.jpg)

### 取引チャット

![取引チャット画面。左に他の取引の一覧、右にメッセージのやり取りと取引完了ボタン](docs/images/chat.jpg)

## 主な機能

- 会員登録・ログイン（Laravel Fortify）
- 商品一覧表示・キーワード検索
- 商品詳細表示・コメント投稿・いいね（お気に入り）
- 商品出品（画像アップロード）・出品の削除（出品者本人のみ。売却済み・取引チャットありは不可）
- 商品購入（配送先住所の一時変更、Stripeの決済画面でのカード支払い・コンビニ支払い。自分の商品と売り切れの商品は購入不可）
- マイページ（プロフィール編集・アイコン画像アップロード、出品/購入/いいね商品一覧）
- 取引チャット（メッセージの送信・編集・削除、取引完了操作、未読通知）
- 取引完了後の相手ユーザーへの評価（5段階評価）
- PC・タブレット・スマートフォンの画面幅に合わせたレイアウト

## 画面遷移・処理フロー

商品閲覧から出品・購入・取引チャット・評価まで、画面がどうつながっているかの全体像です。

```mermaid
flowchart TD
    Register[会員登録] --> Login[ログイン]
    Login --> List[商品一覧 / 検索]
    List -->|商品をクリック| Detail[商品詳細]
    Detail -->|コメント投稿・いいね| Detail
    Detail -->|購入手続きへ| Purchase[購入手続き]
    Purchase -->|購入する| Stripe[Stripeの決済画面]
    Stripe -->|支払い完了| MypageBuy[購入完了 / マイページ]
    Detail -->|出品者にチャット（開始はPOST）| Chat[取引チャット]
    MypageBuy -.->|取引チャットへ| Chat
    Chat -->|取引を完了する + 評価| Complete[評価登録 / 完了通知メール]
    List -->|出品する| Sell[商品出品]
    Sell --> List
```

特に処理が複雑な「商品購入」と「取引チャット〜評価完了」は、二重送信防止のための
行ロック（`lockForUpdate`）を挟んでいるため、シーケンス図で流れを示します。

### 商品購入の流れ

```mermaid
sequenceDiagram
    actor Buyer as 購入者
    participant App as アプリ
    participant Stripe as Stripe（テストモード）
    participant DB as DB (items / purchases)

    Buyer->>App: 商品詳細から「購入手続きへ」
    App-->>Buyer: 購入画面（配送先・支払い方法）
    Buyer->>App: 「購入する」（POST /purchase/{item_id}/create）
    App->>Stripe: Checkoutセッションを作成
    App-->>Buyer: Stripeの決済画面へ移動

    alt カード支払い
        Buyer->>Stripe: テスト用カードで支払う
        Stripe-->>Buyer: アプリへ戻る（/purchase/{item_id}/success）
        App->>Stripe: セッションを取得して支払い済みか確認
    else コンビニ支払い
        Buyer->>Stripe: 支払い番号を発行する
        Stripe->>App: 通知（POST /stripe/webhook、署名を確認）
    end

    App->>DB: トランザクション + items行をロックして購入を記録
    Note over App,DB: 売却済みなら何もしない（二重登録を防ぐ）
```

### 取引チャット〜評価完了の流れ

```mermaid
sequenceDiagram
    actor Buyer as 購入者
    actor Seller as 出品者
    participant Ctrl as ChatController
    participant DB as DB (chats / chat_messages / ratings)
    participant Mail as メール送信

    Buyer->>Ctrl: メッセージ送信
    Ctrl->>DB: chat_messages作成 / 未読通知を更新
    Ctrl-->>Seller: 未読通知バッジを表示

    Seller->>Ctrl: 返信メッセージ送信
    Ctrl->>DB: chat_messages作成 / 未読通知を更新
    Ctrl-->>Buyer: 未読通知バッジを表示

    Buyer->>Ctrl: 「取引を完了する」+ 評価スコア送信
    activate Ctrl
    Ctrl->>DB: トランザクション開始 + chats行をロック取得
    alt 既に評価済み（連打・多重送信）
        Ctrl->>DB: 何もせずロールバック
    else 未評価
        Ctrl->>DB: ratingsにレコード作成
        Ctrl->>DB: chats.is_completed を true に更新してコミット
        Ctrl->>Mail: 相手ユーザーに完了通知メールを送信
        opt メール送信に失敗した場合
            Ctrl->>Ctrl: エラーログに記録するのみで処理は継続（500エラーにしない）
        end
    end
    deactivate Ctrl
    Ctrl-->>Buyer: トップページへリダイレクト
```

## 決済（Stripeテストモード）

**公開デモでは実際の請求は発生しません。** 決済にはStripeのテストモードを使います。テストモードでは実際の
銀行やカードネットワークを通じてお金が動くことはありません。また、テスト用（`sk_test_` / `rk_test_`）以外の
キーが設定された場合は、決済も購入もできないようにしています。

| 支払い方法 | 試し方 | 利用できる金額 |
| --- | --- | --- |
| カード支払い | カード番号 `4242 4242 4242 4242`、有効期限は未来の年月、セキュリティコードは任意の3桁 | 50円以上 |
| コンビニ支払い | 架空の名前とメールアドレスを入力して支払い番号を発行する（実際に支払う必要はありません） | 120円〜30万円 |

- 実在のカード番号や個人情報は入力しないでください。
- コンビニ支払いは、支払い番号を発行した時点で購入完了（Sold）にしています。後から期限切れになっても戻しません。
- コンビニ支払いは支払い番号の画面からアプリへ自動では戻りません。
- 同じ商品の決済を2人が同時に進めた場合、先に完了した人の購入になります。
- 同じStripeアカウントを複数の環境（ローカルと公開環境など）で使っても、決済を作成した環境にだけ購入が記録されます。
- `STRIPE_SECRET` が未設定の場合は、決済画面を挟まずに購入完了になります（画面にもその旨を表示します）。

### 設定

1. Stripeダッシュボード（テストモード）のシークレットキーを `STRIPE_SECRET` に設定します。
2. コンビニ支払いを使う場合は、ダッシュボードの決済手段の設定でコンビニ決済を有効にします。
3. Webhookのエンドポイント `https://（公開URL）/stripe/webhook` を登録し、イベント `checkout.session.completed` を選びます。表示される署名シークレットを `STRIPE_WEBHOOK_SECRET` に設定します（未設定の間はコンビニ支払いを選べません）。
4. ローカルで通知を受け取る場合は、[Stripe CLI](https://docs.stripe.com/stripe-cli) の `stripe listen --forward-to localhost/stripe/webhook` を使い、表示される署名シークレットを設定します。

## 工夫した点

- 出品→購入→取引チャット→評価まで、実際のフリマサービスに近い一連の取引の流れを一通り実装しました。
- 購入・評価は連打や通信の遅延・リトライで多重登録されないよう、`DB::transaction` + `lockForUpdate`
  による行ロックで二重送信を防止しています（上記シーケンス図の分岐部分）。仕様書には無い対応です。
- バリデーションはコントローラに直書きせず、`FormRequest`（`ItemRequest`、`PurchaseRequest`、`CommentRequest`など）に分離し、見通しを良くしています。
- 取引チャットはメッセージの編集・削除や取引完了操作、未読通知まで含めて実装し、単なる一覧・詳細のCRUDで終わらないようにしました。
- 案件シートのテストケース一覧・機能要件をもとにしたFeatureテスト（130件）を整備し、GitHub Actionsで
  push・PR時に自動実行するようにしています。
- ローカル開発はDocker（nginx + PHP-FPM + MySQL）で環境差異なく再現できるようにし、本番はRender + Neon(PostgreSQL)で無料の範囲で公開できる構成にしています。
- 本番用の接続情報やAPP_KEYはコードに含めず、すべて環境変数経由で読み込む形にしています。

## セキュリティ対策

公開後にソースコードのセキュリティ調査を行い、ローカル環境の画面で再現を確認した問題を修正して、
回帰テストを追加しました。

| 対象 | 対策 |
| --- | --- |
| ファイルアップロード | 利用者が付けたファイル名は使わず、サーバー側で名前と拡張子（中身から判定）を決める。`X-Content-Type-Options: nosniff` を付ける |
| チャットの添付画像 | 公開フォルダの外に保存し、ログインと取引当事者の確認を通して配信する。メッセージ削除時に画像も削除する |
| 入力値の検証 | カテゴリーは存在するIDのみ、評価は1〜5のみをサーバー側で受け付ける。コメント・いいねの対象商品はURLで決め、存在しない商品は404にする |
| 権限の確認 | 自分自身の評価、購入者の完了前の出品者評価、他人のチャットの表示をサーバー側で拒否する |
| 商品の削除 | 出品者本人だけが削除できる。売却済み・取引チャットありの商品と、初期データの商品は削除できない |
| CSRF | チャットの開始はPOST（CSRF確認あり）で行い、画面を開くだけではデータを作らない |
| 決済 | テストモードのキーだけを受け付ける。決済の結果はStripeに問い合わせて本人と商品を確認し、通知は署名を確認する。配送先やメールアドレスはStripeに渡さない |
| ログイン | 試行回数を1分間に10回までに制限（メールアドレスの大文字・小文字を区別せずに数える） |
| 個人情報 | 商品詳細のコメント欄には、投稿者の名前と画像だけを渡す |
| 依存パッケージ | CIで `composer audit` を実行し、既知の脆弱性を表示する |

## 使用技術

| 分類 | 技術 |
| --- | --- |
| 言語 | PHP 8.2 |
| フレームワーク | Laravel 9.52.18 |
| 認証 | Laravel Fortify |
| ローカルDB | MySQL 8.0.26（Docker） |
| 本番DB | PostgreSQL（[Neon](https://neon.tech)） |
| Webサーバー | nginx（ローカル） / Apache（本番Dockerイメージ） |
| インフラ（ローカル） | Docker / docker-compose |
| インフラ（本番） | [Render](https://render.com)（Dockerデプロイ） |
| 決済 | Stripe Checkout（テストモード） |
| その他 | MailHog（開発時のメール確認） |

## ER図

```mermaid
erDiagram
    users ||--o{ items : "出品する"
    users ||--o{ likes : "いいねする"
    items ||--o{ likes : "いいねされる"
    users ||--o{ comments : "投稿する"
    items ||--o{ comments : "コメントされる"
    users ||--o{ purchases : "購入する"
    items ||--o{ purchases : "購入される"
    categories ||--o{ item_categories : ""
    items ||--o{ item_categories : ""
    users ||--o{ chats : "buyer"
    users ||--o{ chats : "seller"
    items ||--o{ chats : ""
    chats ||--o{ chat_messages : ""
    users ||--o{ chat_messages : "sender"
    chats ||--o{ chat_notifications : ""
    users ||--o{ chat_notifications : "receiver"
    users ||--o{ ratings : "evaluator"
    users ||--o{ ratings : "evaluated"
    items ||--o{ ratings : ""

    users {
        bigint id PK
        string user_name
        string email
        string password
        string profile_image
        string postal_code
        string address
        string building
    }
    items {
        bigint id PK
        bigint user_id FK
        string item_name
        text description
        int price
        string brand_name
        tinyint status
        string item_image
        boolean is_sold
        boolean is_protected
    }
    likes {
        bigint id PK
        bigint user_id FK
        bigint item_id FK
    }
    comments {
        bigint id PK
        bigint user_id FK
        bigint item_id FK
        text content
    }
    purchases {
        bigint id PK
        bigint user_id FK
        bigint item_id FK
        string shipping_postal_code
        string shipping_address
        string shipping_building
        tinyint payment_method
    }
    categories {
        bigint id PK
        string category_name
    }
    item_categories {
        bigint id PK
        bigint item_id FK
        bigint category_id FK
    }
    chats {
        bigint id PK
        bigint buyer_id FK
        bigint seller_id FK
        bigint item_id FK
        boolean is_completed
    }
    chat_messages {
        bigint id PK
        bigint chat_id FK
        bigint sender_id FK
        text message
        string image
    }
    chat_notifications {
        bigint id PK
        bigint receiver_id FK
        bigint chat_id FK
        int message_count
        boolean is_read
    }
    ratings {
        bigint id PK
        bigint evaluator_id FK
        bigint evaluated_id FK
        bigint item_id FK
        tinyint score
    }
```

## 環境構築（ローカル・Docker）

### Dockerビルド
1. `git clone https://github.com/un-jay/flea-market.git`
2. `cd flea-market`
3. `docker-compose up -d --build`

＊ MySQLは、OSによって起動しない場合があるのでそれぞれのPCに合わせてdocker-compose.ymlファイルを編集してください。

### Laravel環境構築
1. docker-compose exec php bash
2. composer install
3. .env.exampleファイルから.envを作成し、環境変数を構築（DBとMAILは以下のように修正。DBの値はdocker-compose.ymlのローカル開発用の設定です）
````
DB_HOST=mysql
DB_DATABASE=laravel_db
DB_USERNAME=laravel_user
DB_PASSWORD=laravel_pass

MAIL_HOST=mail
MAIL_FROM_ADDRESS=info@example.com
````
決済画面まで試す場合は `STRIPE_SECRET` なども設定します（「[決済（Stripeテストモード）](#決済stripeテストモード)」参照。未設定でも動きます）。
4. php artisan key:generate
5. php artisan migrate
6. php artisan db:seed
7. php artisan storage:link

画面が Permission denied になる場合は、コンテナ内で `chmod -R 777 storage bootstrap/cache` を実行してください（ローカル開発用）。

### テストの実行
```
docker-compose exec -u www-data php php artisan test
```
テストはSQLite（インメモリ）を使うので、ローカルのMySQLのデータは変わりません。

### ローカルURL
- 開発環境：http://localhost/
- phpMyAdmin：http://localhost:8080/
- MailHog：http://localhost:8025/

## ダミーデータ
### C001～C005の商品データを出品したユーザ
- メールアドレス：seller1@example.com
- パスワード：password
### C006～C010の商品データを出品したユーザ
- メールアドレス：seller2@example.com
- パスワード：password
### 何も紐づけられていないユーザ
- メールアドレス：buyer@example.com
- パスワード：password

## 本番デプロイ（Render + Neon）

ローカルはMySQLですが、本番はRender（Dockerデプロイ）+ Neon（PostgreSQL）で無料の範囲で構築しています。

- ビルドにはリポジトリ直下の `Dockerfile` を使用します（ローカルの `docker/php/Dockerfile` とは別物で、Apache + PHPの単一コンテナ構成です）。
- コンテナ起動時（`docker/render/entrypoint.sh`）に設定キャッシュの生成、`migrate --force`、`storage:link` を自動実行します。
- 必要な環境変数の一覧は [`src/.env.production.example`](src/.env.production.example) にまとめています（値は空のテンプレートです）。実際の値はRenderの環境変数設定画面から入力してください。
- `.env` ファイルや接続パスワード、APP_KEYはリポジトリにコミットしていません。すべて環境変数経由で渡す想定です。
- NeonはSSL接続が必須のため、PostgreSQL接続には `sslmode=require` をデフォルトで付与しています（`DB_SSLMODE` で上書き可能）。

### 既知の制約
- Renderの無料プランは一定時間アクセスが無いとスリープするため、しばらく使われていない状態からの初回アクセスは表示までに数十秒かかることがあります。
- Renderの無料プランはファイルシステムが永続化されないため、アップロードした商品画像・アイコン画像はデプロイや再起動のタイミングで消える可能性があります。読み込めない画像は「No Image」の画像に置き換えて表示します。
- 本番のメール送信は未設定です（`MAIL_MAILER=log`）。取引完了の通知メールも実際には届きません（ローカルではMailHogで確認できます）。会員登録時のメール認証を有効化する場合は別途SMTP等の設定が必要です。
