# 開発手順・構築記録＆本番デプロイ引き継ぎ書

## 1. 開発環境・技術スタック
- **リポジトリ**: `https://github.com`
- **ローカル環境**: Docker（PHP 8.4 / Nginx / MySQL 8.0）
- **フレームワーク**: Laravel 13 / Laravel Breeze（Blade + Tailwind CSS + Alpine.js）/ 日本語化済み
- **主要パッケージ**: `barryvdh/laravel-dompdf`（PDF帳票出力・IPAフォント同梱）
- **本番予定先**: GMOホスティング「iCLUSTA」（PHP 8.4 / SSH不可・FTPアップロード運用）

---

## 2. 今回のセッションで実施した開発手順まとめ

### フェーズ1：テンプレートからの新規リポジトリ立ち上げ
1. GitHubテンプレートリポジトリの「Use this template」から `client-project-manager` を作成。
2. ローカルPCへクローンし、`.env` コピー後にコンテナ起動・ビルド・権限付与を実施。
```powershell
docker compose down
cd C:\dockerProject
git clone https://github.com
cd client-project-manager
copy C:\dockerProject\laravel-template\src\.env src\.env

docker compose up -d
docker compose exec app composer install
docker compose exec app npm install
docker compose exec app npm run build
docker compose exec app php artisan migrate
docker compose exec app chmod -R 777 storage bootstrap/cache
```

### フェーズ2：DB構築（マイグレーション・モデル・Seeder）
- ブランチ `feature/db-setup` を作成し、6テーブル分のマイグレーション・モデル（`SoftDeletes`、`withTrashed()` リレーション、`formatted_postal_code` アクセサ）および `DatabaseSeeder` を作成・投入。
- **初期ログインアカウント（Seeder投入済）**:
  - 管理者: `admin@example.com` / パスワード: `password`
  - 一般担当者: `member@example.com` / パスワード: `password`

### フェーズ3：各業務機能の実装（機能別ブランチ開発）
1. **顧客管理（`feature/customers-crud`）**: 一覧・検索・登録・詳細・編集・論理削除。`FormRequest` にて郵便番号7桁化・電話番号半角統一・メール `rfc,dns` チェックを実装。
2. **自社情報設定（`feature/company-profile`）**: 1レコード固定編集画面。インボイス登録番号正規化（`T`＋13桁）、社判・ロゴ画像の `public/uploads/company/` への保存・削除対応（`src/.gitignore` に `/public/uploads/` を追記）。
3. **案件管理（`feature/projects-crud`）**: ステータス管理（商談中/進行中/完了/失注）、顧客紐づけ、予算・納期管理。
4. **見積書・請求書管理（`feature/documents-crud`）**: Alpine.jsによる明細行の動的追加・リアルタイム計算、インボイス制度準拠の税率別端数計算（切り捨て）、見積書から請求書へのワンクリック複製変換（`source_document_id` による相互リンク）。
5. **ゴミ箱復元＆CSV出力（`feature/trash-and-csv`）**: 論理削除データの閲覧・ワンクリック復元（`TrashController`）、Excel文字化け対策済みBOM付きUTF-8 CSVストリーミング出力（`CsvExportController`）。
6. **A4日本語PDF出力（`feature/pdf-export`）**: `barryvdh/laravel-dompdf` を導入し、日本語フォントを `src/storage/fonts/` に配置してA4帳票PDFを出力（`DocumentPdfController`）。
7. **ダッシュボード＆セキュリティ仕上げ（`feature/dashboard-and-security`）**:
   - ダッシュボードに今月の請求合計・未入金一覧・進行中案件数・登録顧客数を集計表示。
   - `routes/auth.php` の `register` ルートをコメントアウトし、外部からの勝手なアカウント登録を遮断（404化）。
   - 管理者（`admin`）専用の「社内担当者管理（`/users`）」画面を実装。
8. **顧客データの安全2段階CSVインポート（`feature/csv-import`）**:
   - Excel出力CSV（Shift-JIS / CP932）および UTF-8（BOMあり・なし）の文字コード自動判別に対応。
   - **2段階インポートフロー**：
     1. **事前チェック（ドライラン）**：DB更新なしで全行のサニタイズとバリデーションを実行し、エラー（行番号付き）と自動正規化の警告ログ（郵便番号7桁化・電話番号半角統一・メール小文字化・担当者未一致時の仮割り当て）を画面および `storage/logs/laravel.log` に出力。
     2. **ダイレクト本登録 ＆ サニタイズCSVダウンロード**：エラー0件時はチェック済みデータと元ファイル名をセッションに一時保持し、ファイル再選択なしで「✓ この内容でそのまま本登録を実行」が可能。また整形後のCSVをダウンロードしてExcelで目視・再編集後のアップロード本登録（再チェック付き）にも対応。
   - 1列目（ID）が空欄の行は新規登録、既存ID指定の行は上書き更新（`DB::transaction` による一括保護）。
9. **案件データの安全2段階CSVインポート（`feature/project-csv-import`）**:
   - 取引先会社名（`company_name`）からの `customer_id` 自動解決に対応。
   - 進捗ステータスの日本語入力（`商談中` / `進行中` / `完了` / `失注`）の自動マッピング、Excelスラッシュ日付（`YYYY/MM/DD`）の `YYYY-MM-DD` 正規化、予定予算のカンマ・全角数字除去を実装。
   - 事前チェック（エラー0件時）からのダイレクト本登録（セッション保持）およびサニタイズ済みCSVダウンロードに対応。

---

## 3. 開発中に得られたトラブルシューティング知見
- **新しいTailwind CSSクラスを追加した際にボタンが透明（白背景に白文字）になる現象**:
  - 新しい色クラス（`bg-indigo-600`, `bg-emerald-600`, `bg-rose-600` 等）をBladeに追加した後は、必ず CSS 再ビルドを実行する。
  - コマンド: `docker compose exec app npm run build`
- **Dompdfの日本語文字化け（`???` 表示）対策**:
  - Windowsの保護フォルダ（`C:\Windows\Fonts`）からは直接コピーできない場合があるため、コンテナ内のUbuntuパッケージからIPAフォントを取得して `storage/fonts/` に配置する。
  - 配置済みフォント: `src/storage/fonts/yumin.ttf` / `yumindb.ttf`（実体はIPA Pゴシック・各6.0MB、Git管理対象に含め済）。

---

## 4. Gitコミット履歴（`main` ブランチ同期済）
```text
（最新のコミットハッシュ） (HEAD -> main, origin/main) Implement safe 2-step project CSV import with customer lookup and date/budget normalization
03d5a19 Implement safe 2-step customer CSV import with direct store from checked session
82b9dc9 Add database design and development guide docs
1eeed3b Fix duplicate middleware line in auth.php
ab26d5a Implement business dashboard, admin user management, and disable public registration
e9e1150 Implement A4 PDF export for estimates and invoices with Japanese font
0afd68e Implement Trash restore and BOM UTF-8 CSV export
7c758bb Implement Document CRUD with dynamic items and invoice duplication
d35a7b4 Implement Project CRUD with search and status badges
b6cefce Implement CompanyProfile edit and update with logo upload
ec56801 Implement Customer CRUD with sanitization and validation
cb0a05b Complete DB setup, models, and seeders
734b547 Initial commit
```

---

## 5. 次回作業：GMOホスティング「iCLUSTA」本番デプロイ引き継ぎメモ

### 確認済みのサーバー情報
- **対象ドメイン**: `https://yujihamada.com`
- **ドキュメントルート（絶対パス）**: `/home/vuser06/0/6/0075060/https://yujihamada.com`
- **PHPバージョン**: **PHP 8.4**（設定済み）
- **運用制約**: SSH不可 / FTPアップロード運用

### 次回開始前にサーバー側で準備すること
1. iCLUSTAのMySQLオプションを有効化し、新規データベースを作成する。
2. 以下の接続情報を控えておく:
   - **データベースホスト名（サーバー名）**
   - **データベース名**
   - **データベースユーザー名**
   - **データベースパスワード**
3. **phpMyAdmin** にログインできることを確認する。

### 次回実施するデプロイ手順（概要）
1. ローカルDocker環境で本番向け最適化ビルドを実行（`npm run build`、`composer install --no-dev --optimize-autoloader`）。
2. ローカルMySQLのデータをSQLファイルにエクスポートし、phpMyAdmin経由でiCLUSTAのMySQLへインポート。
3. 本番用 `.env`（`APP_ENV=production`、`APP_DEBUG=false`、本番DB接続情報）を作成。
4. FTPソフト（WinSCP / FileZilla等）で安全構成にてアップロード:
   - `/home/vuser06/0/6/0075060/laravel_crm/` に Laravel本体（`public` 以外一式）を配置。
   - `/home/vuser06/0/6/0075060/https://yujihamada.com`（直下またはサブディレクトリ）に `public/` の中身を配置し、`index.php` のパスを書き換え。
5. `storage/` と `bootstrap/cache/` のパーミッションを `707` または `777` に設定し、本番URLでログイン・PDF出力の動作確認を行う。
