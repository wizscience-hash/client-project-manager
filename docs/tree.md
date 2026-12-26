# プロジェクトのフォルダー構成

この一覧は、プロジェクトの主要なソースコード・設定・ドキュメントを把握しやすくするためのものです。
依存パッケージ、生成物、キャッシュなどは一覧から除外しています。これらは実行やビルドによって再生成されるため、
構成の概要を読みやすく保つ目的で記載していません。また、`.env` や SQL バックアップなどの機密情報を含み得るファイルも記載していません。

```text
client-project-manager/
├── docker/
│   ├── nginx/
│   │   └── default.conf
│   └── php/
│       ├── Dockerfile
│       └── php.ini
├── docs/
│   ├── ProjectManagement/
│   │   ├── AI_PROMPTS.md
│   │   ├── TODO.md
│   │   └── WORK_LOG.md
│   ├── testdata/
│   ├── customers_import_template.csv
│   ├── DB_DESIGN.md
│   ├── DEV_GUIDE.md
│   ├── INSTALL_DEPLOY_GUIDE.md
│   ├── projects_import_template.csv
│   ├── tree.md
│   └── USER_MANUAL.md
├── src/                         # Laravel アプリケーション
│   ├── app/
│   │   ├── Console/
│   │   │   └── Commands/
│   │   │       └── ResetDemoEnvironment.php
│   │   ├── Http/
│   │   │   ├── Controllers/
│   │   │   │   └── Auth/
│   │   │   └── Requests/
│   │   │       └── Auth/
│   │   ├── Models/
│   │   ├── Providers/
│   │   └── View/
│   │       └── Components/
│   ├── bootstrap/
│   ├── config/
│   ├── database/
│   │   ├── factories/
│   │   ├── migrations/
│   │   └── seeders/
│   │       └── images/
│   ├── lang/
│   │   └── ja/
│   ├── public/
│   │   └── images/
│   ├── resources/
│   │   ├── css/
│   │   ├── js/
│   │   └── views/
│   │       ├── auth/
│   │       ├── company_profile/
│   │       ├── components/
│   │       ├── customers/
│   │       ├── documents/
│   │       ├── layouts/
│   │       ├── profile/
│   │       ├── projects/
│   │       ├── trash/
│   │       └── users/
│   ├── routes/
│   ├── tests/
│   │   ├── Feature/
│   │   │   ├── CompanyProfileSecurityTest.php
│   │   │   ├── DemoEnvironmentResetTest.php
│   │   │   ├── EmailValidationTest.php
│   │   │   └── PublicPathTest.php
│   │   └── Unit/
│   ├── artisan
│   ├── composer.json
│   ├── package.json
│   ├── phpunit.xml
│   └── vite.config.js
├── .gitignore
├── AGENTS.md
├── CHANGELOG.md
├── docker-compose.yml
└── README.md
```

## 一覧から除外しているもの

- `.git/`: Git の内部管理データ
- `src/vendor/`、`src/node_modules/`: Composer／npm の依存パッケージ
- `src/storage/`、`src/bootstrap/cache/`、`src/public/build/`、`src/public/uploads/`: 実行時データ、キャッシュ、ビルド成果物、アップロードデータ
- PHPUnit の実行結果キャッシュなど、ツールが生成するキャッシュファイル
- `.env` などの環境設定ファイルや、SQL バックアップなど機密情報を含み得るファイル

実際の内容は開発や実行状況によって変わるため、このファイルは主要構成の案内として利用してください。
