<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateCompanyProfileRequest;
use App\Models\CompanyProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * 管理者向けの自社情報（帳票印字情報）の表示と更新を処理するコントローラー。
 */
class CompanyProfileController extends Controller
{
    /**
     * 自社情報の編集画面を表示する。
     *
     * @return View 自社情報の編集画面
     *
     * @throws HttpException 管理者以外が実行した場合（403）
     */
    public function edit(): View
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        // 1レコード運用（未作成時は初期レコードを自動生成）
        $profile = CompanyProfile::firstOrCreate(
            ['id' => 1],
            ['company_name' => '自社名を設定してください']
        );

        return view('company_profile.edit', compact('profile'));
    }

    /**
     * 自社情報を更新し、必要に応じてロゴ画像を差し替えまたは削除する。
     *
     * 管理者以外の実行は UpdateCompanyProfileRequest が 403 で拒否する。
     *
     * @param  UpdateCompanyProfileRequest  $request  認可・検証済みの更新リクエスト
     * @return RedirectResponse 編集画面へのリダイレクト
     *
     * @throws ValidationException ロゴ画像の中身が PNG、JPEG 以外の場合
     * @throws FileException ロゴ画像を保存できなかった場合
     */
    public function update(UpdateCompanyProfileRequest $request): RedirectResponse
    {
        $profile = CompanyProfile::firstOrCreate(
            ['id' => 1],
            ['company_name' => '自社名を設定してください']
        );

        $data = $request->safe()->except(['logo', 'remove_logo']);
        $oldLogoPath = $profile->logo_path;
        $shouldDeleteOldLogo = false;

        // ロゴ画像の削除チェック時
        if ($request->boolean('remove_logo') && $oldLogoPath) {
            $data['logo_path'] = null;
            $shouldDeleteOldLogo = true;
        }

        // 新しいロゴ画像のアップロード時
        if ($request->hasFile('logo')) {
            $data['logo_path'] = $this->storeLogo($request->file('logo'));
            $shouldDeleteOldLogo = (bool) $oldLogoPath;
        }

        $profile->update($data);

        // 保存に失敗しても旧ロゴを失わないよう、更新が済んでから削除する
        if ($shouldDeleteOldLogo && File::exists(public_path($oldLogoPath))) {
            File::delete(public_path($oldLogoPath));
        }

        return redirect()
            ->route('company-profile.edit')
            ->with('status', '自社情報を更新しました。');
    }

    /**
     * ロゴ画像を、中身から決めた拡張子と推測できない名前で公開フォルダーへ保存する。
     *
     * 送信されたファイル名と拡張子は偽装できるため使用しない。
     *
     * @param  UploadedFile  $file  アップロードされたロゴ画像
     * @return string public からの相対パス
     *
     * @throws ValidationException 中身が PNG、JPEG 以外の場合
     * @throws FileException ファイルを保存できなかった場合
     */
    private function storeLogo(UploadedFile $file): string
    {
        $extension = match ($file->getMimeType()) {
            'image/png'  => 'png',
            'image/jpeg' => 'jpg',
            default      => throw ValidationException::withMessages([
                'logo' => '社判・ロゴ画像には PNG または JPG 形式の画像を指定してください。',
            ]),
        };

        $uploadDir = public_path('uploads/company');
        File::ensureDirectoryExists($uploadDir);

        $filename = 'logo_' . Str::random(40) . '.' . $extension;
        $file->move($uploadDir, $filename);

        return 'uploads/company/' . $filename;
    }
}
