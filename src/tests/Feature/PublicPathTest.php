<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\Customer;
use App\Models\Document;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

/**
 * 公開フォルダーをアプリ本体の外に置く構成で、ロゴの保存とPDF表示が動くことを確認するFeature Test。
 */
class PublicPathTest extends TestCase
{
    use RefreshDatabase;

    private string $temporaryPublicPath;

    /**
     * アプリ本体の外に、公開フォルダー役の一時ディレクトリを作る。
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->temporaryPublicPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'public-path-'.Str::uuid();
        File::ensureDirectoryExists($this->temporaryPublicPath);
    }

    /**
     * テスト専用の一時ディレクトリを削除する。
     */
    protected function tearDown(): void
    {
        File::deleteDirectory($this->temporaryPublicPath);

        parent::tearDown();
    }

    /**
     * 設定がなければ、標準の public を使い続けることを確認する。
     */
    public function test_default_public_path_is_used_when_not_configured(): void
    {
        foreach ([null, ''] as $publicPath) {
            $this->registerWithPublicPath($publicPath);

            $this->assertSame(base_path('public'), public_path());
        }
    }

    /**
     * 存在しない場所を指定したら、別の場所へ保存せずに例外で止めることを確認する。
     */
    public function test_missing_public_path_throws_exception(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('APP_PUBLIC_PATH');

        $this->registerWithPublicPath($this->temporaryPublicPath.'-missing');
    }

    /**
     * 指定した公開フォルダーにロゴが保存され、アプリ本体の外にあってもPDFに載ることを確認する。
     */
    public function test_logo_outside_application_is_saved_and_rendered_in_pdf(): void
    {
        $this->registerWithPublicPath($this->temporaryPublicPath);
        $admin = User::factory()->create(['role' => 'admin']);
        $document = $this->createDocument($admin);

        $this->actingAs($admin)
            ->put(route('company-profile.update'), ['company_name' => '株式会社テスト'])
            ->assertSessionHasNoErrors();
        $this->assertStringNotContainsString('/Subtype /Image', $this->pdfContent($admin, $document));

        $this->actingAs($admin)
            ->put(route('company-profile.update'), [
                'company_name' => '株式会社テスト',
                'logo' => UploadedFile::fake()->image('logo.png', 10, 10),
            ])
            ->assertSessionHasNoErrors();

        $logoPath = CompanyProfile::findOrFail(1)->logo_path;
        $this->assertFileExists($this->temporaryPublicPath.DIRECTORY_SEPARATOR.$logoPath);
        $this->assertStringContainsString('/Subtype /Image', $this->pdfContent($admin, $document));
    }

    /**
     * ロゴのファイルがない、または画像でない場合は、埋め込まずにPDFを出せることを確認する。
     */
    public function test_pdf_is_rendered_without_unusable_logo(): void
    {
        $this->registerWithPublicPath($this->temporaryPublicPath);
        $admin = User::factory()->create(['role' => 'admin']);
        $document = $this->createDocument($admin);
        File::put($this->temporaryPublicPath.'/broken.png', '画像ではない');

        foreach (['missing.png', 'broken.png'] as $logoPath) {
            CompanyProfile::query()->delete();
            $profile = CompanyProfile::create(['company_name' => '株式会社テスト', 'logo_path' => $logoPath]);

            $this->assertNull($profile->logo_data_uri);
            $this->assertStringNotContainsString('/Subtype /Image', $this->pdfContent($admin, $document));
        }
    }

    /**
     * 公開フォルダーの設定を変え、起動時と同じ登録処理を実行する。
     *
     * @param  string|null  $publicPath  APP_PUBLIC_PATH に相当する値
     */
    private function registerWithPublicPath(?string $publicPath): void
    {
        config(['app.public_path' => $publicPath]);
        (new AppServiceProvider($this->app))->register();
    }

    /**
     * PDFの出力に使う見積書を作る。
     *
     * @param  User  $user  担当者
     * @return Document 作成した見積書
     */
    private function createDocument(User $user): Document
    {
        $customer = Customer::create(['company_name' => '株式会社帳票確認', 'honorific' => '御中']);

        return Document::create([
            'customer_id' => $customer->id,
            'user_id' => $user->id,
            'type' => 'estimate',
            'document_number' => 'EST-TEST-001',
            'title' => 'ロゴ確認',
            'issue_date' => '2026-12-26',
            'status' => 'draft',
        ]);
    }

    /**
     * 帳票PDFを出力し、その中身を返す。
     *
     * @param  User  $user  操作する担当者
     * @param  Document  $document  対象の帳票
     * @return string PDFのバイト列
     */
    private function pdfContent(User $user, Document $document): string
    {
        $content = $this->actingAs($user)->get(route('documents.pdf', $document))->assertOk()->getContent();
        $this->assertStringStartsWith('%PDF', $content);

        return $content;
    }
}
