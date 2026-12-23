<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * 自社情報の権限制御とロゴ画像の安全な保存を検証するFeature Test。
 */
class CompanyProfileSecurityTest extends TestCase
{
    use RefreshDatabase;

    private string $temporaryPublicPath;

    /**
     * 実際の公開フォルダーに触れないよう、保存先を一時ディレクトリへ切り替える。
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->temporaryPublicPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'company-profile-'.Str::uuid();
        $this->app->usePublicPath($this->temporaryPublicPath);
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
     * 拡張子を偽った画像が、中身に合う拡張子と推測できない名前で保存されることを確認する。
     *
     * @param  string  $imageName  生成する画像の形式を決めるファイル名
     * @param  string  $uploadName  送信時に名乗る偽のファイル名
     * @param  string  $expectedExtension  保存後に期待する拡張子
     */
    #[DataProvider('disguisedImageProvider')]
    public function test_disguised_image_is_saved_with_safe_name(
        string $imageName,
        string $uploadName,
        string $expectedExtension,
    ): void {
        $image = UploadedFile::fake()->image($imageName, 10, 10);
        $file = UploadedFile::fake()->createWithContent($uploadName, $image->getContent());
        // fake は名前からMIMEタイプを返すため、中身を判定する実物のクラスで送る
        $upload = new UploadedFile($file->getPathname(), $uploadName, 'text/html', null, true);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->put(route('company-profile.update'), ['company_name' => '株式会社テスト', 'logo' => $upload])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('company-profile.edit'));

        $logoPath = CompanyProfile::findOrFail(1)->logo_path;
        $this->assertMatchesRegularExpression(
            '#\Auploads/company/logo_[A-Za-z0-9]{40}\.'.$expectedExtension.'\z#',
            $logoPath,
        );
        $this->assertFileExists(public_path($logoPath));
        $this->assertCount(1, File::allFiles($this->temporaryPublicPath, true));
    }

    /**
     * 偽装した画像の組み合わせを返す。
     *
     * @return array<string, array{string, string, string}>
     */
    public static function disguisedImageProvider(): array
    {
        return [
            'PNGをHTMLと偽る' => ['logo.png', 'logo.html', 'png'],
            'JPEGをPNGと偽る' => ['logo.jpg', 'logo.png', 'jpg'],
        ];
    }

    /**
     * 画像を名乗る別形式のファイルと、許可していない画像形式を保存しないことを確認する。
     */
    public function test_non_png_or_jpeg_content_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $contents = [
            '<?php echo 1;',
            UploadedFile::fake()->image('logo.gif', 10, 10)->getContent(),
        ];

        foreach ($contents as $content) {
            $file = UploadedFile::fake()->createWithContent('logo.png', $content);
            $upload = new UploadedFile($file->getPathname(), 'logo.png', 'image/png', null, true);

            $this->actingAs($admin)
                ->put(route('company-profile.update'), ['company_name' => '株式会社テスト', 'logo' => $upload])
                ->assertSessionHasErrors('logo');
        }

        $this->assertDirectoryDoesNotExist(public_path('uploads/company'));
    }

    /**
     * ロゴの差し替えと削除で、不要になったファイルが残らないことを確認する。
     */
    public function test_old_logo_is_deleted_on_replace_and_remove(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $oldLogoPath = 'uploads/company/logo_1.png';
        File::ensureDirectoryExists(public_path('uploads/company'));
        File::put(public_path($oldLogoPath), 'old');
        CompanyProfile::forceCreate(['id' => 1, 'company_name' => '変更前', 'logo_path' => $oldLogoPath]);

        $this->actingAs($admin)->put(route('company-profile.update'), [
            'company_name' => '株式会社テスト',
            'logo' => UploadedFile::fake()->image('logo.png', 10, 10),
        ])->assertSessionHasNoErrors();

        $newLogoPath = CompanyProfile::findOrFail(1)->logo_path;
        $this->assertFileDoesNotExist(public_path($oldLogoPath));
        $this->assertFileExists(public_path($newLogoPath));

        $this->actingAs($admin)->put(route('company-profile.update'), [
            'company_name' => '株式会社テスト',
            'remove_logo' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertNull(CompanyProfile::findOrFail(1)->logo_path);
        $this->assertFileDoesNotExist(public_path($newLogoPath));
    }

    /**
     * 一般担当者の表示と更新が403になり、データもファイルも変わらないことを確認する。
     */
    public function test_member_cannot_view_or_update_company_profile(): void
    {
        $member = User::factory()->create(['role' => 'member']);
        CompanyProfile::forceCreate(['id' => 1, 'company_name' => '変更前']);

        $this->actingAs($member)->get(route('company-profile.edit'))->assertForbidden();
        $this->actingAs($member)->put(route('company-profile.update'), [
            'company_name' => '不正な変更',
            'logo' => UploadedFile::fake()->image('logo.png', 10, 10),
        ])->assertForbidden();

        $this->assertDatabaseHas('company_profiles', ['id' => 1, 'company_name' => '変更前']);
        $this->assertDirectoryDoesNotExist(public_path('uploads/company'));
    }

    /**
     * 管理者だけが編集画面を開け、メニューも管理者だけに表示されることを確認する。
     */
    public function test_company_profile_menu_is_visible_only_to_admin(): void
    {
        $url = route('company-profile.edit');

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get($url)->assertOk()->assertSee($url);
        $this->actingAs(User::factory()->create(['role' => 'member']))
            ->get(route('dashboard'))->assertOk()->assertDontSee($url);
    }
}
