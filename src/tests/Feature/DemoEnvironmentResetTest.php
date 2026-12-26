<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Console\Command\Command as SymfonyCommand;
use Tests\TestCase;

/**
 * デモ環境リセットコマンドのデータ・ファイル操作と本番実行制御を検証するFeature Test。
 */
class DemoEnvironmentResetTest extends TestCase
{
    use DatabaseMigrations;

    private string $temporaryPublicPath;

    private string $temporaryStoragePath;

    /**
     * ファイル操作先をテスト専用の一時ディレクトリへ切り替える。
     */
    protected function setUp(): void
    {
        parent::setUp();

        $temporaryDirectory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'demo-reset-'.Str::uuid();
        $this->temporaryPublicPath = $temporaryDirectory.DIRECTORY_SEPARATOR.'public';
        $this->temporaryStoragePath = $temporaryDirectory.DIRECTORY_SEPARATOR.'storage';

        $this->app->usePublicPath($this->temporaryPublicPath);
        config(['filesystems.disks.public.root' => $this->temporaryStoragePath]);
    }

    /**
     * テスト専用の一時ディレクトリを削除する。
     */
    protected function tearDown(): void
    {
        File::deleteDirectory(dirname($this->temporaryPublicPath));

        parent::tearDown();
    }

    /**
     * リセットでDBとアップロードを初期化し、保護対象ファイルを残すことを確認する。
     */
    public function test_demo_environment_reset_reseeds_database_and_preserves_initial_files(): void
    {
        User::factory()->create(['email' => 'temporary@example.com']);
        $publicDisk = Storage::disk('public');
        $publicDisk->put('uploads/temporary.png', 'uploaded');
        $publicDisk->put('.gitignore', '*');
        $publicDisk->put('seeded/default-stamp.png', 'initial');

        $companyUploadDirectory = public_path('uploads/company');
        File::ensureDirectoryExists($companyUploadDirectory.'/seeded');
        File::put($companyUploadDirectory.'/temporary-logo.png', 'uploaded');
        File::put($companyUploadDirectory.'/.gitignore', '*');
        File::put($companyUploadDirectory.'/seeded/default-logo.png', 'initial');

        $this->artisan('demo:reset')
            ->expectsOutputToContain('公開デモ環境のリセットを開始します。')
            ->expectsOutputToContain('公開デモ環境のリセットが完了しました。')
            ->assertExitCode(SymfonyCommand::SUCCESS);

        $this->assertDatabaseHas('users', ['email' => 'demo-admin@systemhousewise.jp']);
        $this->assertDatabaseMissing('users', ['email' => 'temporary@example.com']);
        $this->assertFalse($publicDisk->exists('uploads/temporary.png'));
        $this->assertTrue($publicDisk->exists('.gitignore'));
        $this->assertTrue($publicDisk->exists('seeded/default-stamp.png'));
        $this->assertFileDoesNotExist($companyUploadDirectory.'/temporary-logo.png');
        $this->assertFileExists($companyUploadDirectory.'/.gitignore');
        $this->assertFileExists($companyUploadDirectory.'/seeded/default-logo.png');
    }

    /**
     * 利用者がロゴを差し替えても、リセットで初期のロゴに戻ることを確認する。
     */
    public function test_demo_environment_reset_restores_replaced_logo(): void
    {
        $this->seed();
        $seededLogoPath = CompanyProfile::firstOrFail()->logo_path;
        $this->assertFileExists(public_path($seededLogoPath));

        $this->actingAs(User::where('email', 'demo-admin@systemhousewise.jp')->firstOrFail())
            ->put(route('company-profile.update'), [
                'company_name' => '差し替え確認',
                'logo' => UploadedFile::fake()->image('logo.png', 10, 10),
            ])
            ->assertSessionHasNoErrors();
        $replacedLogoPath = CompanyProfile::firstOrFail()->logo_path;
        $this->assertFileDoesNotExist(public_path($seededLogoPath));

        $this->artisan('demo:reset')->assertExitCode(SymfonyCommand::SUCCESS);

        $profile = CompanyProfile::firstOrFail();
        $this->assertSame($seededLogoPath, $profile->logo_path);
        $this->assertNotNull($profile->logo_data_uri);
        $this->assertFileDoesNotExist(public_path($replacedLogoPath));
    }

    /**
     * 本番環境で --force がない場合にDBとファイルを変更せず中断することを確認する。
     */
    public function test_production_reset_without_force_is_rejected_without_changes(): void
    {
        $this->app['env'] = 'production';
        $user = User::factory()->create(['email' => 'keep@example.com']);
        $publicDisk = Storage::disk('public');
        $publicDisk->put('uploads/temporary.png', 'uploaded');

        $this->artisan('demo:reset')
            ->expectsOutputToContain('本番環境で実行するには --force オプションが必要です。')
            ->assertExitCode(SymfonyCommand::FAILURE);
        $this->app['env'] = 'testing';

        $this->assertDatabaseHas('users', ['id' => $user->id]);
        $this->assertTrue($publicDisk->exists('uploads/temporary.png'));
    }

    /**
     * 本番環境でも --force が指定されればリセットが実行されることを確認する。
     */
    public function test_production_reset_with_force_reseeds_database(): void
    {
        $this->app['env'] = 'production';
        User::factory()->create(['email' => 'temporary@example.com']);

        $this->artisan('demo:reset', ['--force' => true])
            ->assertExitCode(SymfonyCommand::SUCCESS);
        $this->app['env'] = 'testing';

        $this->assertDatabaseHas('users', ['email' => 'demo-admin@systemhousewise.jp']);
        $this->assertDatabaseMissing('users', ['email' => 'temporary@example.com']);
    }
}
