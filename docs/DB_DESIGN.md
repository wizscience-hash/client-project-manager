# データベース設計書（顧客・案件・見積／請求書管理システム）

版数：v1.2 / 最終更新日：2027年1月1日

## 改訂履歴

| 版数 | 更新日 | 変更内容 |
| :--- | :--- | :--- |
| v1.2 | 2027-01-01 | 列の説明8か所を、DBの列コメントの言葉に統一 |
| v1.1 | 2026-12-26 | メールの検証を書式だけに統一。ロゴの保存先の説明を、公開フォルダー基準に変更 |
| v1.0 | 2026-12-23以前 | 初版。以前の変更はGitの履歴を参照 |

## 1. システム構成・設計方針
- **システム名**: 顧客・案件・見積／請求書管理システム（`client-project-manager`）
- **組織・アカウントモデル**: 単一組織 × 複数担当者
  - 社内メンバーは `users` テーブルで権限（`admin` / `member`）を分けて管理。
  - 自社情報（会社名・住所・インボイス番号・振込先口座・社判ロゴ）は `company_profiles` テーブルで1レコード一元管理。
- **帳票管理モデル**: 見積書・請求書の統合管理（`documents` + `document_items`）
  - `type` カラム（`estimate` / `invoice`）で種別を区別し、見積書から請求書へのワンクリック複製変換に対応。
  - `source_document_id`（自己参照外部キー）により、複製元の見積書と請求書の金額変更・履歴を相互追跡可能。
- **データ保全（論理削除）**:
  - 主要4テーブル（`users` / `customers` / `projects` / `documents`）に `SoftDeletes`（`deleted_at`）を採用。
  - ゴミ箱画面からのワンクリック復元、および過去帳票閲覧時の `withTrashed()` 参照による整合性維持を実装。
- **入力正規化（サニタイズ）およびバリデーション方針**:
  - フォームリクエスト（`prepareForValidation()`）にて保存前に自動正規化を実施。
  - **郵便番号（`postal_code`）**: 全角→半角変換・ハイフン除去を行い、半角数字7桁で格納（表示時に `XXX-XXXX` へ自動整形）。
  - **電話番号（`phone`）**: 全角数字・長音記号を半角へ変換し、半角数字＋ハイフン形式で格納。
  - **インボイス登録番号（`invoice_number`）**: 全角→半角大文字変換を行い、`T`＋半角数字13桁（計14文字）で格納。
  - **メールアドレス（`email`）**: 前後空白除去・全角→半角・小文字化を実施後、全環境共通の `email:rfc`（書式だけ）で検証。ドメインのDNSは調べない。
  - **住所分割**: 帳票（PDF）出力時の意図しない途中改行を防ぐため、`address1`（都道府県・番地）と `address2`（建物名・部屋番号）に分割。

---

## 2. ER図（テーブル関連図）

```mermaid
erDiagram
    users ||--o{ customers : "主担当(user_id)"
    users ||--o{ projects : "案件担当(user_id)"
    users ||--o{ documents : "発行担当(user_id)"
    customers ||--o{ projects : "発注元(customer_id)"
    customers ||--o{ documents : "宛先(customer_id)"
    projects ||--o{ documents : "関連案件(project_id)"
    documents ||--o{ documents : "複製元追跡(source_document_id)"
    documents ||--|{ document_items : "明細行(document_id)"

    company_profiles {
        bigint id PK
        string company_name "自社名・屋号"
        string postal_code "郵便番号(7桁)"
        string address1 "所在地1"
        string address2 "所在地2"
        string phone "代表電話番号"
        string email "代表メール"
        string invoice_number "インボイス登録番号"
        text bank_info "振込先口座情報"
        string logo_path "社判・ロゴ画像パス"
    }

    users {
        bigint id PK
        string name "担当者氏名"
        string email "ログインメール"
        string department "部署・役職"
        string role "権限(admin/member)"
        timestamp deleted_at "論理削除日時"
    }

    customers {
        bigint id PK
        bigint user_id FK "主担当者ID"
        string company_name "取引先会社名"
        string department "先方部署名"
        string contact_name "先方担当者名"
        string honorific "敬称(御中/様)"
        string postal_code "郵便番号(7桁)"
        string address1 "住所1"
        string address2 "住所2"
        string phone "電話番号"
        string email "メールアドレス"
        text notes "社内共有メモ"
        timestamp deleted_at "論理削除日時"
    }

    projects {
        bigint id PK
        bigint customer_id FK "顧客ID"
        bigint user_id FK "案件担当者ID"
        string title "案件名"
        string status "進捗ステータス"
        date start_date "開始予定日"
        date due_date "納期・完了予定日"
        int budget "予定予算"
        text description "案件概要"
        timestamp deleted_at "論理削除日時"
    }

    documents {
        bigint id PK
        bigint customer_id FK "宛先顧客ID"
        bigint project_id FK "関連案件ID"
        bigint user_id FK "発行担当者ID"
        bigint source_document_id FK "複製元帳票ID"
        string type "種別(estimate/invoice)"
        string document_number "帳票番号(UNIQUE)"
        string title "件名"
        date issue_date "発行日"
        date due_date "有効期限・支払期限"
        string status "状態"
        int subtotal "税抜小計"
        int tax_amount "消費税額"
        int total_amount "税込合計"
        text notes "備考欄"
        timestamp deleted_at "論理削除日時"
    }

    document_items {
        bigint id PK
        bigint document_id FK "帳票ID"
        int sort_order "表示順"
        string item_name "品目・作業内容"
        decimal quantity "数量"
        string unit "単位"
        int unit_price "単価"
        int tax_rate "税率(10/8/0)"
        int amount "行小計"
    }
```

---

## 3. テーブル定義一覧（全6テーブル）

### ① `company_profiles`（自社情報設定：1レコード運用 / 物理削除）

| カラム名 | データ型 | NULL | デフォルト | 説明・備考 |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT` (PK) | 不可 | AUTO | 主キー |
| `company_name` | `VARCHAR(255)` | 不可 | - | 自社名・屋号 |
| `postal_code` | `VARCHAR(7)` | 可 | `NULL` | 郵便番号（半角数字7桁格納・表示時 `XXX-XXXX` 整形） |
| `address1` | `VARCHAR(255)` | 可 | `NULL` | 所在地1（都道府県・市区町村・番地） |
| `address2` | `VARCHAR(255)` | 可 | `NULL` | 所在地2（建物名・階数・部屋番号） |
| `phone` | `VARCHAR(20)` | 可 | `NULL` | 代表電話番号（半角数字＋ハイフン格納） |
| `email` | `VARCHAR(255)` | 可 | `NULL` | 代表メールアドレス |
| `invoice_number` | `VARCHAR(14)` | 可 | `NULL` | インボイス登録番号（`T`＋13桁） |
| `bank_info` | `TEXT` | 可 | `NULL` | 振込先口座情報（請求書印字用） |
| `logo_path` | `VARCHAR(255)` | 可 | `NULL` | 社判・ロゴ画像パス（公開フォルダーからの相対パス。例: `uploads/company/logo_….png`） |
| `created_at` / `updated_at` | `TIMESTAMP` | 可 | `NULL` | 作成日時・更新日時 |

### ② `users`（社内担当者：Breeze拡張 / 論理削除）

| カラム名 | データ型 | NULL | デフォルト | 説明・備考 |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT` (PK) | 不可 | AUTO | 主キー |
| `name` | `VARCHAR(255)` | 不可 | - | 担当者氏名 |
| `email` | `VARCHAR(255)` | 不可 | - | ログイン用メールアドレス（UNIQUE） |
| `email_verified_at` | `TIMESTAMP` | 可 | `NULL` | メール認証日時 |
| `password` | `VARCHAR(255)` | 不可 | - | ハッシュ化パスワード |
| `department` | `VARCHAR(100)` | 可 | `NULL` | 部署・役職 |
| `role` | `VARCHAR(20)` | 不可 | `'member'` | 権限（`admin`: 管理者 / `member`: 一般） |
| `remember_token` | `VARCHAR(100)` | 可 | `NULL` | ログイン維持トークン |
| `created_at` / `updated_at` | `TIMESTAMP` | 可 | `NULL` | 作成日時・更新日時 |
| `deleted_at` | `TIMESTAMP` | 可 | `NULL` | 論理削除日時 |

### ③ `customers`（顧客・取引先マスタ / 論理削除）

| カラム名 | データ型 | NULL | デフォルト | 説明・備考 |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT` (PK) | 不可 | AUTO | 主キー |
| `user_id` | `BIGINT` (FK) | 可 | `NULL` | 自社主担当者ID（`users.id` / `nullOnDelete`） |
| `company_name` | `VARCHAR(255)` | 不可 | - | 取引先会社名 |
| `department` | `VARCHAR(100)` | 可 | `NULL` | 先方部署名 |
| `contact_name` | `VARCHAR(100)` | 可 | `NULL` | 先方担当者名 |
| `honorific` | `VARCHAR(20)` | 不可 | `'御中'` | 敬称（`御中` / `様`） |
| `postal_code` | `VARCHAR(7)` | 可 | `NULL` | 郵便番号（半角数字7桁格納） |
| `address1` | `VARCHAR(255)` | 可 | `NULL` | 住所1（都道府県・市区町村・番地） |
| `address2` | `VARCHAR(255)` | 可 | `NULL` | 住所2（建物名・階数・部屋番号） |
| `phone` | `VARCHAR(20)` | 可 | `NULL` | 電話番号（半角数字＋ハイフン格納） |
| `email` | `VARCHAR(255)` | 可 | `NULL` | メールアドレス |
| `notes` | `TEXT` | 可 | `NULL` | 社内共有メモ |
| `created_at` / `updated_at` | `TIMESTAMP` | 可 | `NULL` | 作成日時・更新日時 |
| `deleted_at` | `TIMESTAMP` | 可 | `NULL` | 論理削除日時 |

### ④ `projects`（案件管理 / 論理削除）

| カラム名 | データ型 | NULL | デフォルト | 説明・備考 |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT` (PK) | 不可 | AUTO | 主キー |
| `customer_id` | `BIGINT` (FK) | 不可 | - | 顧客ID（`customers.id`） |
| `user_id` | `BIGINT` (FK) | 可 | `NULL` | 案件担当者ID（`users.id` / `nullOnDelete`） |
| `title` | `VARCHAR(255)` | 不可 | - | 案件名 |
| `status` | `VARCHAR(30)` | 不可 | `'negotiating'` | 進捗（`negotiating` / `in_progress` / `completed` / `lost`） |
| `start_date` | `DATE` | 可 | `NULL` | 開始予定日 |
| `due_date` | `DATE` | 可 | `NULL` | 納期・完了予定日 |
| `budget` | `INTEGER` | 可 | `NULL` | 予定予算（円） |
| `description` | `TEXT` | 可 | `NULL` | 案件概要（要件メモを含む） |
| `created_at` / `updated_at` | `TIMESTAMP` | 可 | `NULL` | 作成日時・更新日時 |
| `deleted_at` | `TIMESTAMP` | 可 | `NULL` | 論理削除日時 |

### ⑤ `documents`（見積書・請求書ヘッダ / 論理削除）

| カラム名 | データ型 | NULL | デフォルト | 説明・備考 |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT` (PK) | 不可 | AUTO | 主キー |
| `customer_id` | `BIGINT` (FK) | 不可 | - | 宛先顧客ID（`customers.id`） |
| `project_id` | `BIGINT` (FK) | 可 | `NULL` | 関連案件ID（`projects.id` / `nullOnDelete`） |
| `user_id` | `BIGINT` (FK) | 可 | `NULL` | 発行担当者ID（`users.id` / `nullOnDelete`） |
| `source_document_id` | `BIGINT` (FK) | 可 | `NULL` | 複製元帳票ID（`documents.id` 自己参照 / `nullOnDelete`） |
| `type` | `VARCHAR(20)` | 不可 | - | 帳票種別（`estimate`: 見積書 / `invoice`: 請求書） |
| `document_number` | `VARCHAR(50)` | 不可 | - | 帳票番号（UNIQUE） |
| `title` | `VARCHAR(255)` | 不可 | - | 件名 |
| `issue_date` | `DATE` | 不可 | - | 発行日 |
| `due_date` | `DATE` | 可 | `NULL` | 有効期限・支払期限 |
| `status` | `VARCHAR(20)` | 不可 | `'draft'` | 状態（`draft` / `sent` / `accepted` / `paid` / `canceled`） |
| `subtotal` | `INTEGER` | 不可 | `0` | 税抜小計 |
| `tax_amount` | `INTEGER` | 不可 | `0` | 消費税額 |
| `total_amount` | `INTEGER` | 不可 | `0` | 税込合計 |
| `notes` | `TEXT` | 可 | `NULL` | 備考欄（PDF枠内に印字） |
| `created_at` / `updated_at` | `TIMESTAMP` | 可 | `NULL` | 作成日時・更新日時 |
| `deleted_at` | `TIMESTAMP` | 可 | `NULL` | 論理削除日時 |

### ⑥ `document_items`（見積書・請求書明細行 / 物理削除）

| カラム名 | データ型 | NULL | デフォルト | 説明・備考 |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT` (PK) | 不可 | AUTO | 主キー |
| `document_id` | `BIGINT` (FK) | 不可 | - | 帳票ID（`documents.id` / `cascadeOnDelete`） |
| `sort_order` | `INTEGER` | 不可 | `1` | 表示順 |
| `item_name` | `VARCHAR(255)` | 不可 | - | 品目名（作業内容を含む） |
| `quantity` | `DECIMAL(10, 2)` | 不可 | `1.00` | 数量（小数対応） |
| `unit` | `VARCHAR(20)` | 可 | `NULL` | 単位 |
| `unit_price` | `INTEGER` | 不可 | `0` | 単価（円） |
| `tax_rate` | `INTEGER` | 不可 | `10` | 税率（`10` / `8` / `0`） |
| `amount` | `INTEGER` | 不可 | `0` | 行小計（`数量 × 単価`） |
| `created_at` / `updated_at` | `TIMESTAMP` | 可 | `NULL` | 作成日時・更新日時 |
