<?php

namespace Database\Seeders;

use App\Models\CompanyProfile;
use App\Models\Customer;
use App\Models\Document;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * 公開デモと開発用の初期データを登録するSeeder。
 */
class DatabaseSeeder extends Seeder
{
    /**
     * 自社情報、担当者、顧客、案件、帳票の初期データを登録する。
     *
     * @throws RuntimeException 会社ロゴを公開フォルダーへコピーできなかった場合
     */
    public function run(): void
    {
        // 1. 自社情報（1レコード）
        CompanyProfile::create([
            'company_name' => '株式会社サンプルシステムズ',
            'postal_code' => '8300001',
            'address1' => '福岡県久留米市中央町1-1',
            'address2' => '久留米ビジネスセンター 4F',
            'phone' => '0942-00-0000',
            'email' => 'info@example.com',
            'invoice_number' => 'T1234567890123',
            'bank_info' => "福岡銀行 久留米営業部\n普通 1234567\nカ）サンプルシステムズ",
            'logo_path' => $this->publishCompanyLogo(),
        ]);

        // 2. 社内担当者（管理者1名・一般1名）
        $admin = User::create([
            'name' => '山田 太郎',
            'email' => 'demo-admin@systemhousewise.jp',
            'department' => '営業開発部',
            'role' => 'admin',
            'password' => Hash::make('password'),
        ]);

        $member = User::create([
            'name' => '佐藤 花子',
            'email' => 'demo-member@systemhousewise.jp',
            'department' => '制作部',
            'role' => 'member',
            'password' => Hash::make('password'),
        ]);

        // 3. 顧客マスタ（2社）
        $customer1 = Customer::create([
            'user_id' => $admin->id,
            'company_name' => '株式会社テスト商事',
            'department' => '情報システム部',
            'contact_name' => '鈴木 一郎',
            'honorific' => '様',
            'postal_code' => '8100001',
            'address1' => '福岡県福岡市中央区天神1-1-1',
            'address2' => '天神ビル 8F',
            'phone' => '092-000-1111',
            'email' => 'suzuki@example.com',
            'notes' => '月末締め・翌月末払い',
        ]);

        $customer2 = Customer::create([
            'user_id' => $member->id,
            'company_name' => '有限会社九州クリエイト',
            'department' => null,
            'contact_name' => '高橋 健太',
            'honorific' => '様',
            'postal_code' => '8300032',
            'address1' => '福岡県久留米市東町2-3',
            'address2' => null,
            'phone' => '0942-11-2222',
            'email' => 'takahashi@example.com',
            'notes' => '20日締め・翌月20日払い',
        ]);

        // 4. 案件（2件）
        $project1 = Project::create([
            'customer_id' => $customer1->id,
            'user_id' => $admin->id,
            'title' => 'コーポレートサイト刷新およびCMS構築',
            'status' => 'in_progress',
            'start_date' => '2026-12-01',
            'due_date' => '2027-02-28',
            'budget' => 1100000,
            'description' => 'Laravelによるお知らせ管理・問い合わせフォーム実装を含むサイトリニューアル',
        ]);

        $project2 = Project::create([
            'customer_id' => $customer2->id,
            'user_id' => $member->id,
            'title' => '業務日報Webシステム保守運用',
            'status' => 'negotiating',
            'start_date' => '2027-01-01',
            'due_date' => '2027-12-31',
            'budget' => 600000,
            'description' => '月額保守サポートおよび小規模改修対応',
        ]);

        // 5. 見積書（1件）
        $estimate = Document::create([
            'customer_id' => $customer1->id,
            'project_id' => $project1->id,
            'user_id' => $admin->id,
            'source_document_id' => null,
            'type' => 'estimate',
            'document_number' => 'EST-202612-001',
            'title' => 'コーポレートサイト刷新費用（お見積り）',
            'issue_date' => '2026-12-01',
            'due_date' => '2026-12-31',
            'status' => 'accepted',
            'subtotal' => 1000000,
            'tax_amount' => 100000,
            'total_amount' => 1100000,
            'notes' => 'サーバー・ドメイン費用は別途実費となります。',
        ]);

        $estimate->items()->createMany([
            ['sort_order' => 1, 'item_name' => '要件定義・画面設計', 'quantity' => 1, 'unit' => '式', 'unit_price' => 300000, 'tax_rate' => 10, 'amount' => 300000],
            ['sort_order' => 2, 'item_name' => 'フロントエンド・CMS開発実装', 'quantity' => 1, 'unit' => '式', 'unit_price' => 700000, 'tax_rate' => 10, 'amount' => 700000],
        ]);

        // 6. 請求書（上記見積書からの複製＋追加オプションあり）
        $invoice = Document::create([
            'customer_id' => $customer1->id,
            'project_id' => $project1->id,
            'user_id' => $admin->id,
            'source_document_id' => $estimate->id,
            'type' => 'invoice',
            'document_number' => 'INV-202612-001',
            'title' => 'コーポレートサイト刷新費用（ご請求）',
            'issue_date' => '2026-12-06',
            'due_date' => '2027-01-31',
            'status' => 'sent',
            'subtotal' => 1150000,
            'tax_amount' => 115000,
            'total_amount' => 1265000,
            'notes' => 'お振込手数料は貴社にてご負担をお願いいたします。',
        ]);

        $invoice->items()->createMany([
            ['sort_order' => 1, 'item_name' => '要件定義・画面設計', 'quantity' => 1, 'unit' => '式', 'unit_price' => 300000, 'tax_rate' => 10, 'amount' => 300000],
            ['sort_order' => 2, 'item_name' => 'フロントエンド・CMS開発実装', 'quantity' => 1, 'unit' => '式', 'unit_price' => 700000, 'tax_rate' => 10, 'amount' => 700000],
            ['sort_order' => 3, 'item_name' => '【追加オプション】アクセス解析初期設定', 'quantity' => 1, 'unit' => '式', 'unit_price' => 150000, 'tax_rate' => 10, 'amount' => 150000],
        ]);
    }

    /**
     * 架空の会社のロゴを、公開フォルダーへコピーする。
     *
     * 利用者がロゴを差し替えると公開側のファイルは消えるため、登録のたびに原本からコピーする。
     * seeded/ 配下は demo:reset の削除対象にならない。
     *
     * @return string 公開フォルダーからの相対パス
     *
     * @throws RuntimeException コピーできなかった場合
     */
    private function publishCompanyLogo(): string
    {
        $logoPath = 'uploads/company/seeded/sample-systems-logo.png';

        File::ensureDirectoryExists(dirname(public_path($logoPath)));

        if (! File::copy(database_path('seeders/images/sample-systems-logo.png'), public_path($logoPath))) {
            throw new RuntimeException("会社ロゴをコピーできませんでした: {$logoPath}");
        }

        return $logoPath;
    }
}
