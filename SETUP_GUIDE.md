# Laravel 汎用開発環境構築・運用手引書（Docker構成）

Windows（Docker Desktop）上で、本番サーバー（GMOホスティング「iCLUSTA」等）と環境を合わせた **PHP 8.4 + Nginx + MySQL 8.0 + Laravel**（バージョンは2026/12/6現在の最新）のコンテナ環境を構築・再利用するための手引書です。


---

## 1. 全体構成とディレクトリ構造

URL文字列によるビルドエラーを防ぐため、ComposerおよびNode.jsはDocker公式イメージからのマルチステージコピー（`COPY --from=...`）を採用しています。

### ディレクトリ構成
```text
laravel-template/
├── docker-compose.yml       # コンテナ全体の統括設定
├── docker/
│   ├── nginx/
│   │   └── default.conf     # Webサーバー（Nginx）設定
│   └── php/
│       ├── Dockerfile       # PHP・Composer・Node.js環境構築設定
│       └── php.ini          # PHP設定（日本語・メモリ・アップロード上限）
└── src/                     # Laravel本体（※初回ビルド時に自動生成）
```

---

## 2. 各種設定ファイル（テンプレート）

新規作成時は、以下の4ファイルをUTF-8（改行コード：`LF`）で作成します。

### ① `docker-compose.yml`
```yaml
services:
  app:
    build:
      context: ./docker/php
    volumes:
      - ./src:/var/www/html
    working_dir: /var/www/html
    depends_on:
      - db

  web:
    image: nginx:alpine
    ports:
      - "8080:80"
    volumes:
      - ./src:/var/www/html
      - ./docker/nginx/default.conf:/etc/nginx/conf.d/default.conf
    depends_on:
      - app

  db:
    image: mysql:8.0
    ports:
      - "3306:3306"
    environment:
      MYSQL_DATABASE: laravel_db
      MYSQL_USER: laravel_user
      MYSQL_PASSWORD: secret
      MYSQL_ROOT_PASSWORD: root_secret
      TZ: Asia/Tokyo
    volumes:
      - db-data:/var/lib/mysql
    command: --character-set-server=utf8mb4 --collation-server=utf8mb4_unicode_ci

volumes:
  db-data:
```

### ② `docker/php/Dockerfile`
```dockerfile
FROM php:8.4-fpm

# 必要なパッケージとPHP拡張のインストール（GD, MySQL, ZIP等）
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libzip-dev \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libonig-dev \
    libxml2-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo_mysql mbstring zip exif pcntl bcmath gd \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Composerのインストール
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Node.js (LTS版: v22) のインストール（ViteでのJS/CSSビルド用）
COPY --from=node:22-slim /usr/local/bin /usr/local/bin
COPY --from=node:22-slim /usr/local/lib/node_modules /usr/local/lib/node_modules

COPY ./php.ini /usr/local/etc/php/php.ini

WORKDIR /var/www/html
```

### ③ `docker/php/php.ini`
```ini
memory_limit = 512M
upload_max_filesize = 50M
post_max_size = 50M
date.timezone = "Asia/Tokyo"

[mbstring]
mbstring.language = "Japanese"
```

### ④ `docker/nginx/default.conf`
```nginx
server {
    listen 80;
    server_name localhost;
    root /var/www/html/public;

    index index.php index.html;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass app:9000;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

---

## 3. 初回セットアップ手順（PowerShell）

`laravel-template` フォルダに移動し、以下の手順でコンテナ立ち上げとLaravel導入を行います。

### ステップ1：コンテナのビルドと起動
```powershell
docker compose up -d --build
```
※実行すると `src` フォルダが自動生成されます。

### ステップ2：Laravelプロジェクトの作成
```powershell
docker compose exec app composer create-project laravel/laravel .
```
※末尾の `.`（ドット）を忘れないこと（`src/` 直下に展開するため）。

### ステップ3：データベース接続設定（`src/.env` の編集）
`src/.env` ファイルを開き、`DB_` 関連の項目を以下のように書き換えます。
```env
DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=laravel_db
DB_USERNAME=laravel_user
DB_PASSWORD=secret
```

### ステップ4：マイグレーション実行と動作確認
```powershell
docker compose exec app php artisan migrate
```
ブラウザで `http://localhost:8080` にアクセスし、Laravelのトップ画面が表示されれば完了です。

---

## 4. 新規案件・別アプリ用に環境を再利用する手順

雛形（`laravel-template`）を使って新しいアプリを作る場合は、以下の手順で複製します。

1. `laravel-template` フォルダを丸ごとコピーし、新しいプロジェクト名にリネームする（例：`crm-app`）。
2. コピーしたフォルダ内に前回の `src/` フォルダや `.git/` がある場合は削除する。
3. （複数プロジェクトを同時に動かす場合のみ）`docker-compose.yml` のポート番号を変更する。
   - Web：`8080:80` → `8081:80`
   - DB：`3306:3306` → `3307:3306`
4. 「3. 初回セットアップ手順」のステップ1〜4を実行する。

---

## 5. 日常のよく使うDocker・Laravelコマンド

作業ディレクトリ（`docker-compose.yml` がある場所）で実行します。

| 目的 | コマンド |
| :--- | :--- |
| **コンテナの起動**（2回目以降） | `docker compose up -d` |
| **コンテナの停止**（作業終了時） | `docker compose stop` |
| **コンテナの完全削除**（設定変更時など） | `docker compose down` |
| **コンテナ内のシェルに入る** | `docker compose exec app bash` |
| **Artisanコマンドの実行** | `docker compose exec app php artisan [コマンド]` |
| **フロントエンドのビルド**（JS/CSS） | `docker compose exec app npm run build` |
| **データベースとボリュームの初期化** | `docker compose down -v`（※DBデータも全消去） |

---

## 6. バージョンアップ・セキュリティパッチ適用時の手順

PHPの脆弱性修正パッチが出た場合や、PHP・Node.js・Laravelのメジャーバージョンを上げる際のメンテナンス手順です。

### ケースA：同じバージョン内で最新セキュリティパッチを適用する（例：PHP 8.4.x の最新化）
ベースイメージのキャッシュを破棄して再ビルドすることで、最新の修正パッチが適用されます。

```powershell
# 1. キャッシュを使わずに最新イメージを取得して再ビルド
docker compose build --no-cache

# 2. コンテナを再作成して起動
docker compose up -d

# 3. バージョンが更新されたか確認
docker compose exec app php -v
```

### ケースB：PHPやNode.jsのメジャーバージョンを変更する（例：PHP 8.4 → 8.5、Node 22 → 24）
1. `docker/php/Dockerfile` のバージョン指定部分を書き換える。
   ```dockerfile
   FROM php:8.5-fpm
   # ...
   COPY --from=node:24-slim /usr/local/bin /usr/local/bin
   COPY --from=node:24-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
   ```
2. 本番サーバー（iCLUSTA等）のコントロールパネルでもPHPバージョンを合わせる。
3. キャッシュなしで再ビルド＆起動を実行する。
   ```powershell
   docker compose build --no-cache
   docker compose up -d
   ```

### ケースC：Laravel本体・ライブラリ（Composer / npm）のアップデート
既存の `src/` プロジェクト内のパッケージを最新化する手順です。

```powershell
# PHPパッケージ（Laravel含む）の更新
docker compose exec app composer update

# JavaScriptパッケージの更新
docker compose exec app npm update

# キャッシュのクリア（設定反映のため）
docker compose exec app php artisan optimize:clear
```
※メジャーバージョンアップ（例：Laravel 11 → 12）を行う場合は、事前に `src/composer.json` の `laravel/framework` バージョン指定を書き換えてから `composer update` を実行します。

---

## 7. 本番サーバー（iCLUSTA等）へのデプロイ時の注意点

共用レンタルサーバー（SSH不可・Docker不可）へ公開する際は、ローカルのDocker環境でビルドを完結させてからFTPでアップロードします。

1. **ローカルで本番用ビルドを実行**
   ```powershell
   docker compose exec app composer install --optimize-autoloader --no-dev
   docker compose exec app npm run build
   ```
2. **サーバー設定の調整**
   - 本番用の `.env` に書き換える（`APP_ENV=production`、`APP_DEBUG=false`、本番DB情報）。
   - ドキュメントルート（公開フォルダ）の仕様に合わせて、ルート直下に `.htaccess` を配置し、`public/` へルーティングさせる。
3. **FTPソフトでアップロード**
   - `vendor/` フォルダおよび `public/build/` フォルダを含めて一式をアップロードする（`node_modules/` は不要）。
