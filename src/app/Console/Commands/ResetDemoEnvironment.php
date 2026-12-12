<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Console\Command\Command as SymfonyCommand;

/**
 * 公開デモ環境のデータベースとアップロードファイルを初期状態へ戻すコマンド。
 */
class ResetDemoEnvironment extends Command
{
    protected $signature = 'demo:reset {--force : 本番環境で確認を省略して実行する}';

    protected $description = '公開デモ環境を初期サンプルデータへリセットします。';

    /**
     * デモ環境のデータベースを再構築し、アップロードファイルを整理する。
     *
     * @return int 正常終了時は成功コード、実行を中断した場合は失敗コード
     */
    public function handle(): int
    {
        if ($this->laravel->environment('production') && ! $this->option('force')) {
            $message = '本番環境で実行するには --force オプションが必要です。';

            Log::warning('公開デモ環境のリセットを中断しました。', ['reason' => $message]);
            $this->error($message);

            return SymfonyCommand::FAILURE;
        }

        Log::info('公開デモ環境のリセットを開始します。');
        $this->info('公開デモ環境のリセットを開始します。');

        $exitCode = Artisan::call('migrate:fresh', ['--seed' => true, '--force' => true]);

        if ($exitCode !== SymfonyCommand::SUCCESS) {
            Log::error('公開デモ環境のデータベース再構築に失敗しました。', ['exit_code' => $exitCode]);
            $this->error('データベースの再構築に失敗したため、画像ファイルの整理を中断しました。');

            return $exitCode;
        }

        $deletedFiles = $this->cleanUploadedFiles();

        Log::info('公開デモ環境のリセットが完了しました。', ['deleted_files' => $deletedFiles]);
        $this->info("公開デモ環境のリセットが完了しました。（削除ファイル数: {$deletedFiles}）");

        return SymfonyCommand::SUCCESS;
    }

    /**
     * 公開ディスクと会社ロゴのアップロード先から初期ファイル以外を削除する。
     *
     * .gitignore と seeded/ 配下の初期ファイルは保持する。
     *
     * @return int 削除したファイル数
     *
     * @throws RuntimeException ファイルを削除できなかった場合
     */
    private function cleanUploadedFiles(): int
    {
        $deletedFiles = 0;
        $publicDisk = Storage::disk('public');

        foreach ($publicDisk->allFiles() as $path) {
            if ($this->isProtectedFile($path)) {
                continue;
            }

            if (! $publicDisk->delete($path)) {
                throw new RuntimeException("公開ディスクのファイルを削除できませんでした: {$path}");
            }

            $deletedFiles++;
        }

        $companyUploadDirectory = public_path('uploads/company');

        if (File::isDirectory($companyUploadDirectory)) {
            foreach (File::allFiles($companyUploadDirectory, true) as $file) {
                $relativePath = substr($file->getPathname(), strlen($companyUploadDirectory) + 1);
                $relativePath = str_replace(DIRECTORY_SEPARATOR, '/', $relativePath);

                if ($this->isProtectedFile($relativePath)) {
                    continue;
                }

                if (! File::delete($file->getPathname())) {
                    throw new RuntimeException("会社ロゴのアップロードファイルを削除できませんでした: {$relativePath}");
                }

                $deletedFiles++;
            }
        }

        return $deletedFiles;
    }

    /**
     * .gitignore または Seeder の初期ファイルに該当するパスか判定する。
     *
     * @param  string  $path  ディスクまたはアップロード先からの相対パス
     * @return bool 保持対象の場合は true
     */
    private function isProtectedFile(string $path): bool
    {
        $normalizedPath = str_replace('\\', '/', $path);
        $filename = basename($normalizedPath);

        return $filename === '.gitignore' || str_starts_with($normalizedPath, 'seeded/');
    }
}
