<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * ログインユーザーの認証パスワード更新を処理するコントローラー。
 */
class PasswordController extends Controller
{
    /**
     * ログインユーザーのパスワードを更新し、デモアカウントは拒否する。
     *
     * @param  Request  $request  パスワード更新リクエスト
     * @return RedirectResponse 更新結果画面へのリダイレクト
     *
     * @throws ValidationException 入力値がパスワード更新ルールに違反した場合
     */
    public function update(Request $request): RedirectResponse
    {
        if ($request->user()->isDemoAccount()) {
            return back()->withErrors([
                'demo_account' => User::DEMO_ACCOUNT_PROTECTION_MESSAGE,
            ]);
        }

        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('status', 'password-updated');
    }
}
