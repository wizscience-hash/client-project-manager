# 顧客・案件・見積／請求書管理システム（Client & Project Manager）

中小企業や制作・開発チーム向けの、顧客管理・案件進捗管理・見積書／請求書作成（A4 PDF出力・CSV一括入出力対応）を一元化する業務Webアプリケーションです。


## クイックアクセス（デモ環境・各種ドキュメント）

### 発注者・採用担当者様向け（動作確認デモ）

実際の画面操作やPDF出力・CSVインポートをお試しいただけます（※サンプルデータ投入済）。
• ポートフォリオ集トップ: https://systemhousewise.jp/
• デモシステム URL: https://systemhousewise.jp/crm/
• 管理者アカウント: demo-admin@systemhousewise.jp / パスワード: password
• 一般担当者アカウント: demo-member@systemhousewise.jp / パスワード: password
• 操作マニュアル: docs/USER_MANUAL.md をご参照ください。

### エンジニア・技術者様向け（構築・品質保証）

• インストール・本番デプロイ手順: docs/INSTALL_DEPLOY_GUIDE.md（Docker / 共用レンタルサーバー / AWS EC2 対応）
• データベース設計書・ER図: docs/DB_DESIGN.md
• 自動テスト（PHPUnit）: Unit・Featureテスト 81件（367アサーション） 実装済（php artisan test で全件パス確認済）

## 主な機能
- **業務ダッシュボード**: 今月の請求合計、未入金（送付済）請求一覧、進行中案件数、登録顧客数を集計表示。
- **顧客・案件・帳票CRUD**:
  - 取引先（顧客）管理、案件進捗管理（商談中 / 進行中 / 完了 / 失注）、見積書・請求書の統合管理。
  - **見積書 → 請求書ワンクリック複製変換**: 見積明細を引き継いで請求書下書きを作成し、追加オプションや金額変更後も相互リンク（`source_document_id`）で追跡可能。
  - **インボイス制度対応**: 税率別（10% / 8% / 0%）の端数処理計算、適格請求書発行事業者登録番号（`T`＋13桁）の正規化・印字。
- **A4日本語PDF帳票出力**: `barryvdh/laravel-dompdf` と日本語フォント同梱により、環境依存なく綺麗なA4見積書・請求書を出力。
- **安全な2段階CSVインポート ＆ エクスポート**:
  - Excel出力CSV（Shift-JIS / UTF-8）の文字コード自動判別に対応。
  - DB更新前の**事前チェック（ドライラン）**でエラー行検出と自動正規化（郵便番号7桁化・電話番号半角統一など）の警告ログを表示し、エラー0件時はファイル再選択なしでそのまま本登録可能。
- **データ保全とセキュリティ**:
  - 主要4テーブル（担当者・顧客・案件・帳票）に論理削除（`SoftDeletes`）を採用し、ゴミ箱画面からのワンクリック復元に対応。
  - 外部からの新規登録ルート（`/register`）を閉鎖し、管理者（`admin`）専用の社内担当者管理画面を実装。

## 技術スタック
- **バックエンド**: PHP 8.4 / Laravel 13 / Laravel Breeze
- **フロントエンド**: Blade / Tailwind CSS / Alpine.js
- **データベース**: MySQL 8.0
- **開発環境**: Docker（PHP-FPM / Nginx / MySQL）
- **PDF生成**: `barryvdh/laravel-dompdf`

## ドキュメント一覧（`docs/`）
- [データベース設計書（ER図・テーブル定義）](docs/DB_DESIGN.md)
- [インストール・構築＆本番デプロイガイド](docs/INSTALL_DEPLOY_GUIDE.md)
- [一般使用者向け 操作マニュアル](docs/USER_MANUAL.md)

## ローカル環境での起動手順（Docker）
```bash
git clone https://github.com/wizscience-hash/client-project-manager.git
cd client-project-manager
cp src/.env.example src/.env

docker compose up -d
docker compose exec app composer install
docker compose exec app npm install
docker compose exec app npm run build
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
docker compose exec app chmod -R 777 storage bootstrap/cache
```
- **初期ログインアカウント（Seeder投入後）**:
  - 管理者: `demo-admin@systemhousewise.jp` / パスワード: `password`
  - 一般担当者: `demo-member@systemhousewise.jp` / パスワード: `password`
