<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * メールアドレスを、ドメインのDNSに左右されず書式だけで検証することを確認するFeature Test。
 *
 * example.com はメールを受け取らないドメインのため、DNSまで調べる検証では必ずエラーになる。
 */
class EmailValidationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    /**
     * 操作に使う管理者を用意する。
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    /**
     * 自社情報に example.com のアドレスを保存でき、書式の誤りは拒否することを確認する。
     */
    public function test_company_profile_email_is_validated_by_format_only(): void
    {
        $this->actingAs($this->admin)
            ->put(route('company-profile.update'), ['company_name' => '株式会社テスト', 'email' => 'info@example.com'])
            ->assertSessionHasNoErrors();
        $this->assertSame('info@example.com', CompanyProfile::findOrFail(1)->email);

        $this->actingAs($this->admin)
            ->put(route('company-profile.update'), ['company_name' => '株式会社テスト', 'email' => 'info@https://example.com'])
            ->assertSessionHasErrors('email');
        $this->assertSame('info@example.com', CompanyProfile::findOrFail(1)->email);
    }

    /**
     * 顧客の登録で example.com のアドレスを保存でき、書式の誤りは拒否することを確認する。
     */
    public function test_customer_email_is_validated_by_format_only(): void
    {
        $customer = ['company_name' => '株式会社メール確認', 'honorific' => '御中'];

        $this->actingAs($this->admin)
            ->post(route('customers.store'), [...$customer, 'email' => 'contact@example.com'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('customers', ['email' => 'contact@example.com']);

        $this->actingAs($this->admin)
            ->post(route('customers.store'), [...$customer, 'email' => 'contact@https://example.com'])
            ->assertSessionHasErrors('email');
        $this->assertDatabaseCount('customers', 1);
    }

    /**
     * 顧客CSVの事前チェックで、example.com は通り、書式の誤りはエラーになることを確認する。
     */
    public function test_customer_csv_email_is_validated_by_format_only(): void
    {
        $header = 'ID,会社名,先方部署,先方担当者,敬称,郵便番号,住所1,住所2,電話番号,メールアドレス,自社主担当者メール,社内共有メモ';

        foreach (['csv@example.com' => false, 'csv@https://example.com' => true] as $email => $hasErrors) {
            $content = $header."\n,株式会社CSV確認,,,御中,,,,,{$email},,";

            $this->actingAs($this->admin)
                ->post(route('customers.import.check'), [
                    'csv_file' => UploadedFile::fake()->createWithContent('customers.csv', $content),
                ]);

            $this->assertSame($hasErrors, ! empty(session('import_errors')), $email);
        }
    }

    /**
     * デモの初期データを、変更せずに編集画面から保存し直せることを確認する。
     */
    public function test_seeded_records_can_be_saved_again(): void
    {
        $temporaryPublicPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'email-validation-'.Str::uuid();
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($temporaryPublicPath));
        $this->app->usePublicPath($temporaryPublicPath);
        $this->seed();

        $profile = CompanyProfile::firstOrFail();
        $this->assertNotNull($profile->email);
        $this->actingAs($this->admin)
            ->put(route('company-profile.update'), $profile->only($profile->getFillable()))
            ->assertSessionHasNoErrors();

        $customers = Customer::all();
        $this->assertNotEmpty($customers);
        foreach ($customers as $customer) {
            $this->actingAs($this->admin)
                ->put(route('customers.update', $customer), $customer->only($customer->getFillable()))
                ->assertSessionHasNoErrors();
        }
    }
}
