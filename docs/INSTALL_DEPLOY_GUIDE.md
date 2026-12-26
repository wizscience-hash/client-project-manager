
# インストール・構築 ＆ 本番デプロイガイド

版数：v1.1 / 最終更新日：2026年12月26日

## 改訂履歴

| 版数 | 更新日 | 変更内容 |
| :--- | :--- | :--- |
| v1.1 | 2026-12-26 | 公開フォルダーを分ける構成の設定 `APP_PUBLIC_PATH` と、空の `public` フォルダーの作成手順を追加。初期アカウントの変更と、公開フォルダーに置く画像を追記 |
| v1.0 | 2026-12-23以前 | 初版。以前の変更はGitの履歴を参照 |

本システム（顧客・案件・見積／請求書管理システム）を、ローカル開発環境・社内LAN・共用レンタルサーバー・クラウドVPSへ構築・展開するための技術者向け手順書です。

## 動作要件

- PHP: 8.4 以上（必須拡張: bcmath, ctype, curl, dom, fileinfo, gd, mbstring, openssl, pdo_mysql, tokenizer, xml, zip）
- データベース: MySQL 8.0 以上
- Node.js: 20.x 以上（フロントエンドビルド用）
- Composer: 2.x

### パターンA：Docker環境での構築（ローカル開発・社内LAN運用）

Docker Desktop または Docker Engine が導入された環境で最もスムーズに立ち上げる手順です。

#### 1. リポジトリの取得と環境変数ファイルの準備

```bash
git clone https://github.com/wizscience-hash/client-project-manager.git
cd client-project-manager
cp src/.env.example src/.env
```

#### 2. コンテナ起動と依存パッケージのインストール

```bash
docker compose up -d
docker compose exec app composer install
docker compose exec app npm install
docker compose exec app npm run build
```

#### 3. アプリケーションキー生成・DBマイグレーション・権限設定

```bash
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
docker compose exec app chmod -R 775 storage bootstrap/cache
```

#### 4. 動作確認・自動テスト実行

ブラウザで http://localhost:8080 へアクセスし、以下の初期アカウントでログインします。
- 管理者（admin）: demo-admin@systemhousewise.jp / パスワード: password
- 一般担当者（member）: demo-member@systemhousewise.jp / パスワード: password
品質検証用の自動テスト（PHPUnit Featureテスト 37件）は以下のコマンドで実行できます。

```bash
docker compose exec app php artisan test
```

### パターンB：共用レンタルサーバーへの本番デプロイ（SSH不可環境対応）

iCLUSTA+ やエックスサーバー等の共用レンタルサーバー（サブディレクトリ /crm/ 公開構成）へ展開する手順です。

#### 1. ローカル環境での本番用ビルドとDBダンプ出力

```bash
docker compose exec app composer install --optimize-autoloader --no-dev
docker compose exec app npm run build
docker compose exec db mysqldump -u root -proot laravel > backup_crm.sql
```

#### 2. サーバー側でのデータベース作成とインポート

1. レンタルサーバーの管理パネルから MySQL 8.0 データベースと接続ユーザーを作成します。
2. phpMyAdmin にログインし、ローカルで出力した backup_crm.sql をインポートします。

#### 3. FTP / WinSCP でのファイル分離配置

セキュリティ確保のため、Laravel本体（非公開領域）と public/（Web公開領域）を分離してアップロードします。
- 非公開領域（例: /laravel_crm/）: src/ 配下の全ファイル・フォルダ（public/ を除く）を配置します。
- Web公開領域（例: /public_html/crm/）: src/public/ 配下の全ファイル（index.php, .htaccess, build/ 等）を配置します。

#### 4. 本番用 .env と index.php のパス調整

1. /laravel_crm/.env を本番設定に書き換えます（APP_ENV=production、APP_DEBUG=false、APP_URL=https://example.com、本番DB接続情報）。
2. /public_html/crm/index.php のパスを非公開領域の laravel_crm を指すように変更します。

```php
require __DIR__.'/../../laravel_crm/vendor/autoload.php';
$app = require_once __DIR__.'/../../laravel_crm/bootstrap/app.php';
```

3. /laravel_crm/.env に、Web公開領域の絶対パスを追加します。設定しないと、ロゴ画像が公開されない場所に保存され、画面とPDFに表示されません。

```dotenv
APP_PUBLIC_PATH=/サーバー上の絶対パス/public_html/crm
```

ログイン画面のロゴ（`src/public/images/`）も、/public_html/crm/images/ に置きます。

指定したフォルダーがない場合、アプリはエラーで停止します。/laravel_crm/bootstrap/cache/config.php がある場合は、設定を読み直すために削除します。

4. /laravel_crm/public/ がなければ、空のフォルダーを作成します。PDF出力ライブラリが起動時に参照するため、削除しないでください。
5. /laravel_crm/storage/ および /laravel_crm/bootstrap/cache/ に書き込み権限（775 または 777）を付与します。

### パターンC：クラウドVPS / AWS EC2 での構築（Nginx + PHP-FPM）

Ubuntu 24.04 LTS 等のLinuxサーバーへ直接構築する手順です。

#### 1. ミドルウェア（PHP 8.4 / MySQL 8.0 / Nginx / Node.js）の導入

```bash
sudo apt update && sudo apt install -y nginx mysql-server unzip git curl
sudo apt install -y php8.4-fpm php8.4-mysql php8.4-mbstring php8.4-xml php8.4-gd php8.4-curl php8.4-zip php8.4-bcmath
```

#### 2. アプリ配置と本番セットアップ

```bash
cd /var/www
git clone https://github.com/wizscience-hash/client-project-manager.git
cd client-project-manager/src
cp .env.example .env
composer install --optimize-autoloader --no-dev
npm ci && npm run build
php artisan key:generate
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
sudo chown -R www-data:www-data storage bootstrap/cache public/uploads
```

## 公開デモ環境の定期リセット

公開デモ環境をSeederの初期サンプルデータへ戻す場合は、アプリケーションのルートで次のコマンドを実行します。

```bash
php artisan demo:reset
```

本番環境では誤実行防止のため `--force` が必須です。cron などの無人実行では、公開デモ専用のデータベースを指定したうえで次のように実行します。

```bash
cd /path/to/client-project-manager/src && php artisan demo:reset --force
```

このコマンドは `migrate:fresh --seed` を実行してデータベース内の全テーブルを再作成し、`storage/app/public` と、公開フォルダー（`APP_PUBLIC_PATH`、未設定なら `public`）の `uploads/company` にあるアップロードファイルを削除します。`.gitignore` と各領域の `seeded/` 配下に置いた初期ファイルは保持されます。会社ロゴは、`database/seeders/images/` の原本から `uploads/company/seeded/` へ毎回コピーされます。業務データを含むデータベースでは実行しないでください。

## 本番公開後の最終チェックリスト

- 常時SSL（HTTPS）化: http:// アクセスが https:// へ自動リダイレクトされること。
- デバッグモード無効化: .env が APP_DEBUG=false になっていること。
- 初期パスワード変更: demo-admin@systemhousewise.jp 等の初期パスワードを強固なものへ変更済みであること。
- セキュリティ確認: /register へアクセスして 404 Not Found になること（外部からの勝手なアカウント作成防止）。
- 帳票・ファイル機能確認: A4日本語PDFのプレビュー・ダウンロード、CSVインポート（ドライラン〜本登録）、自社ロゴ画像のアップロードが正常に動作すること。
