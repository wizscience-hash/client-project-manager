# Laravel Docker Starter Template

Docker Desktop (Windows) 上で、本番共用サーバー（PHP 8.4 + MySQL 8.0）と環境を合わせた Laravel 開発をすぐに開始するための汎用テンプレートです。

## 構成スペック
* **Webサーバー**: Nginx (Alpine) / ポート `8080`
* **PHP**: PHP 8.4-FPM (GD, MySQL, ZIP, mbstring 等導入済み)
* **データベース**: MySQL 8.0 (`utf8mb4` / `Asia/Tokyo`) / ポート `3306`
* **フレームワーク**: Laravel 13 + Laravel Breeze (Blade + Tailwind CSS)
* **初期設定**: タイムゾーン（`Asia/Tokyo`）・日本語化（`laravel-lang`）適用済み

## クローン後の起動コマンド（PowerShell）

テンプレートから新規リポジトリを作成して `git clone` した後、プロジェクトルートで以下を実行します。

```powershell
copy C:\dockerProject\laravel-template\src\.env src\.env
docker compose up -d
docker compose exec app composer install
docker compose exec app npm install
docker compose exec app npm run build
docker compose exec app php artisan migrate
docker compose exec app chmod -R 777 storage bootstrap/cache
```

起動後、ブラウザで `http://localhost:8080` にアクセスしてください。

※詳細な構築・運用手順はリポジトリ内の `SETUP_GUIDE.md` を参照してください。
