# Laravel ひな型完成＆ポートフォリオ本番開発 立ち上げ手引書

前編の『Laravel 汎用開発環境構築・運用手引書』で構築した基盤（PHP 8.4 + Nginx + MySQL 8.0 + Laravel 13）をベースに、**再利用可能なテンプレートリポジトリの完成**と、**新規案件・ポートフォリオ開発（顧客・案件・見積／請求書管理システム等）の立ち上げ**を行う手順書です。

---

## 8. 初期画面の権限エラー解消（Windows / WSL2環境対策）

初回マイグレーション後、ブラウザアクセス時に `tempnam(): file created in the system's temporary directory` 等の書き込み権限エラーが発生した場合は、以下を実行してキャッシュ領域に権限を付与します。

```powershell
docker compose exec app chmod -R 777 storage bootstrap/cache
docker compose exec app php artisan optimize:clear
```

---

## 9. ひな型（テンプレート）の機能仕上げ

次回以降の新規開発で毎回同じ初期設定を行わずに済むよう、**ログイン認証機能（Laravel Breeze）**と**日本仕様化（タイムゾーン・日本語メッセージ）**をひな型に組み込みます。

### ステップ1：認証機能（Laravel Breeze）の導入
FTP運用（GMO「iCLUSTA」等）と相性が良く保守性の高い **Blade + Tailwind CSS** 構成で導入します。

```powershell
# 1. Breezeのインストールとファイル生成
docker compose exec app composer require laravel/breeze --dev
docker compose exec app php artisan breeze:install blade

# 2. フロントエンドのビルドとマイグレーション実行
docker compose exec app npm install
docker compose exec app npm run build
docker compose exec app php artisan migrate

# 3. 権限の付与
docker compose exec app chmod -R 777 storage bootstrap/cache
```
※ ブラウザで `http://localhost:8080` を再読み込みし、右上に「Log in」「Register」が表示されれば成功です。

### ステップ2：タイムゾーンと日本語化の設定

#### ① `src/.env` の変更
```env
APP_LOCALE=ja
APP_FALLBACK_LOCALE=ja
APP_FAKER_LOCALE=ja_JP
APP_TIMEZONE=Asia/Tokyo
```

#### ② `src/config/app.php` の変更
`.env` が未設定の場合でも日本語・日本時間が維持されるよう、デフォルト値も書き換えます。

```php
'timezone' => env('APP_TIMEZONE', 'Asia/Tokyo'),

'locale' => env('APP_LOCALE', 'ja'),

'fallback_locale' => env('APP_FALLBACK_LOCALE', 'ja'),

'faker_locale' => env('APP_FAKER_LOCALE', 'ja_JP'),
```

#### ③ 日本語翻訳パッケージ（Laravel Lang）の導入
バリデーションエラーや認証画面の項目を日本語化します。

```powershell
docker compose exec app composer require laravel-lang/common --dev
docker compose exec app php artisan lang:add ja
docker compose exec app chmod -R 777 storage bootstrap/cache
docker compose exec app php artisan optimize:clear
```
※ `http://localhost:8080/register` にアクセスし、「氏名」「メール」「パスワード」と日本語表示されていれば完了です。

---

## 10. Git初期化とGitHubテンプレートリポジトリ化

完成したひな型を安全に保存し、ワンクリックで複製できるようにします。

### ステップ1：ルート直下の `.gitignore` 作成
`laravel-template/.gitignore` を作成し、OS・エディタ設定や万が一の `.env` 漏洩を防ぎます（※`src/.gitignore` はLaravel標準のものをそのまま使用）。

```gitignore
# OS・エディタ関連
.DS_Store
Thumbs.db
.vscode/
.idea/

# 環境変数ファイル（全階層で除外）
.env
.env.*
!.env.example

# SQLiteファイル
*.sqlite
*.sqlite3
```

### ステップ2：初回コミットとGitHubへのプッシュ
（※PC初回利用時のみ `git config --global user.email` と `user.name` を設定します）

```powershell
# 1. リポジトリ初期化と除外確認（src/.env や vendor が含まれないことを確認）
git init
git add .
git status

# 2. 初回コミット
git commit -m "Initial commit: Docker + Laravel 13 + Breeze + Japanese template"

# 3. GitHubで作成した空リポジトリへプッシュ
git remote add origin https://github.com【ユーザー名】/laravel-docker-template.git
git branch -M main
git push -u origin main
```

### ステップ3：GitHubでのテンプレート有効化
1. GitHubの対象リポジトリページで **「Settings」＞「General」** を開く。
2. 一番上の **「Template repository」** にチェックを入れる。

---

## 11. 新規プロジェクト（ポートフォリオ本番アプリ）の立ち上げ手順

テンプレートから実際の開発用プロジェクト（例：`client-project-manager`）を複製して起動する手順です。

### ステップ1：GitHubでテンプレートから新規リポジトリ作成
1. テンプレートリポジトリのトップページ右上にある **「Use this template」＞「Create a new repository」** をクリック。
2. 新しいリポジトリ名を入力し、公開設定（ポートフォリオとしてコードを見せる場合は **Public**）を選んで作成する。

### ステップ2：ローカルPCへの複製と環境起動
ポート（`8080` / `3306`）の競合を防ぐため、必ずひな型側のコンテナを停止してから作業します。

```powershell
# 1. ひな型側のコンテナを停止（laravel-templateフォルダ内で実行）
docker compose down

# 2. 作業親ディレクトリへ移動し、新規リポジトリをクローン
cd C:\dockerProject
git clone https://github.com【ユーザー名】/【新規リポジトリ名】.git
cd 【新規リポジトリ名】

# 3. 除外されていた .env をひな型からコピー
copy C:\dockerProject\laravel-template\src\.env src\.env

# 4. コンテナ起動と依存パッケージ・ビルド復元
docker compose up -d
docker compose exec app composer install
docker compose exec app npm install
docker compose exec app npm run build
docker compose exec app php artisan migrate
docker compose exec app chmod -R 777 storage bootstrap/cache
```

### ステップ3：別スレッド・開発開始時の引き継ぎメモ
新しいチャットスレッドで開発を進める際は、以下の前提を共有してスタートします。

* **環境**：PHP 8.4 / Nginx / MySQL 8.0 / Laravel 13 / Breeze（Blade + Tailwind CSS）/ 日本語化済み
* **本番先**：GMOホスティング「iCLUSTA」（SSH不可・FTPアップロード運用）
* **次の工程**：データベース設計（ER図・テーブル定義）→ マイグレーション・モデル作成 → CRUD画面実装 → PDF出力機能 → iCLUSTAデプロイ

---

## 12. 推奨VS Code拡張機能（PHP / Laravel開発プロファイル）

Docker用プロファイルをベースに複製し、以下の拡張機能を追加すると開発効率が向上します。

* **PHP Intelephense**（`Intelephense.com`）：PHPのコード補完・型チェック・定義ジャンプ
* **Laravel Extension Pack**：Blade構文ハイライト、ルート・ビュー補完、Artisanコマンド連携
* **Tailwind CSS IntelliSense**：Tailwind CSSのクラス名補完とプレビュー
* **Database Client**（`Weijan Chen`）：VS Code上でMySQL（`127.0.0.1:3306` / DB名 `laravel_db` / ユーザー `laravel_user` / パスワード `secret`）の中身をGUI閲覧・編集
