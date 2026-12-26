<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CsvImportAndExportTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create([
            'email' => 'demo-admin@systemhousewise.jp',
            'role'  => 'admin',
        ]);
    }

    public function test_customer_csv_dry_run_normalizes_data_and_stores_checked_records(): void
    {
        // 全角郵便番号・全角ハイフン電話番号・敬称空欄を含むCSVを作成
        $csvContent = implode("\n", [
            'ID,会社名,先方部署,先方担当者,敬称,郵便番号,住所1,住所2,電話番号,メールアドレス,自社主担当者メール,社内共有メモ',
            ',株式会社CSVテスト,営業部,佐藤 花子,,８３０－０００１,福岡県久留米市1-1,,０９４２－１１－２２２２,SATO@GMAIL.COM,demo-admin@systemhousewise.jp,備考テスト',
        ]);

        $file = UploadedFile::fake()->createWithContent('customers.csv', $csvContent);

        // 1. 事前チェック（ドライラン）：この時点ではDBに保存されない
        $checkResponse = $this->actingAs($this->user)
            ->from(route('customers.import.create'))
            ->post(route('customers.import.check'), [
                'csv_file' => $file,
            ]);

        $checkResponse->assertRedirect(route('customers.import.create'));
        $checkResponse->assertSessionHas('check_done', true);
        $checkResponse->assertSessionHas('import_errors', []);
        $this->assertDatabaseMissing('customers', ['company_name' => '株式会社CSVテスト']);

        // 2. ファイル再選択なしでの本登録（storeChecked）
        $storeResponse = $this->actingAs($this->user)
            ->post(route('customers.import.store-checked'));

        $storeResponse->assertRedirect(route('customers.index'));

        // 自動正規化（郵便番号7桁化、半角電話、小文字メール、デフォルト敬称）されてDB登録されることを確認
        $this->assertDatabaseHas('customers', [
            'company_name' => '株式会社CSVテスト',
            'honorific'    => '御中',
            'postal_code'  => '8300001',
            'phone'        => '0942-11-2222',
            'email'        => 'sato@gmail.com',
            'user_id'      => $this->user->id,
        ]);
    }

    public function test_customer_csv_dry_run_detects_validation_errors(): void
    {
        // 会社名空欄・不正な敬称を含むエラーCSV
        $csvContent = implode("\n", [
            'ID,会社名,先方部署,先方担当者,敬称,郵便番号,住所1,住所2,電話番号,メールアドレス,自社主担当者メール,社内共有メモ',
            ',,,鈴木 一郎,殿,123,福岡県,,,invalid-email,,',
        ]);

        $file = UploadedFile::fake()->createWithContent('invalid.csv', $csvContent);

        $response = $this->actingAs($this->user)
            ->from(route('customers.import.create'))
            ->post(route('customers.import.check'), [
                'csv_file' => $file,
            ]);

        $response->assertRedirect(route('customers.import.create'));
        $this->assertNotEmpty(session('import_errors'));
        $this->assertNull(session('sanitized_csv_preview'));
    }

    public function test_csv_export_endpoints_download_utf8_csv(): void
    {
        Customer::create([
            'company_name' => 'エクスポート確認株式会社',
            'honorific'    => '御中',
        ]);

        $this->actingAs($this->user)
            ->get(route('export.customers'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->actingAs($this->user)
            ->get(route('export.projects'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->actingAs($this->user)
            ->get(route('export.documents'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }
}
