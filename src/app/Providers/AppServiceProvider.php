<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use RuntimeException;

/**
 * アプリケーション全体の初期設定を行うサービスプロバイダー。
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * 公開フォルダーの場所が設定されていれば、public_path() の基準を切り替える。
     *
     * index.php ではなくここで行い、画面と artisan コマンドの両方に反映させる。
     *
     * @throws RuntimeException 設定された場所にフォルダーがない場合
     */
    public function register(): void
    {
        $publicPath = config('app.public_path');

        if (! $publicPath) {
            return;
        }

        if (! is_dir($publicPath)) {
            throw new RuntimeException("APP_PUBLIC_PATH のフォルダーが見つかりません: {$publicPath}");
        }

        $this->app->usePublicPath($publicPath);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
