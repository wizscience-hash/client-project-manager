<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateCompanyProfileRequest;
use App\Models\CompanyProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class CompanyProfileController extends Controller
{
    public function edit(): View
    {
        // 1レコード運用（未作成時は初期レコードを自動生成）
        $profile = CompanyProfile::firstOrCreate(
            ['id' => 1],
            ['company_name' => '自社名を設定してください']
        );

        return view('company_profile.edit', compact('profile'));
    }

    public function update(UpdateCompanyProfileRequest $request): RedirectResponse
    {
        $profile = CompanyProfile::firstOrCreate(
            ['id' => 1],
            ['company_name' => '自社名を設定してください']
        );

        $data = $request->safe()->except(['logo', 'remove_logo']);
        $uploadDir = public_path('uploads/company');

        // ロゴ画像の削除チェック時
        if ($request->boolean('remove_logo') && $profile->logo_path) {
            $oldFile = public_path($profile->logo_path);
            if (File::exists($oldFile)) {
                File::delete($oldFile);
            }
            $data['logo_path'] = null;
        }

        // 新しいロゴ画像のアップロード時
        if ($request->hasFile('logo')) {
            if ($profile->logo_path && File::exists(public_path($profile->logo_path))) {
                File::delete(public_path($profile->logo_path));
            }
            if (!File::exists($uploadDir)) {
                File::makeDirectory($uploadDir, 0755, true);
            }
            $file = $request->file('logo');
            $filename = 'logo_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move($uploadDir, $filename);
            $data['logo_path'] = 'uploads/company/' . $filename;
        }

        $profile->update($data);

        return redirect()
            ->route('company-profile.edit')
            ->with('status', '自社情報を更新しました。');
    }
}
