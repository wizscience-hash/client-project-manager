<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * ログインユーザーのプロフィール表示・更新・削除を処理するコントローラー。
 */
class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * プロフィール情報を更新し、デモアカウントのメール変更を拒否する。
     *
     * @param  ProfileUpdateRequest  $request  検証済みプロフィール更新リクエスト
     * @return RedirectResponse 更新後のプロフィール画面へのリダイレクト
     *
     * @throws ValidationException 入力値がプロフィール更新ルールに違反した場合
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        if ($user->isDemoAccount() && $validated['email'] !== $user->email) {
            return Redirect::route('profile.edit')->withErrors([
                'demo_account' => User::DEMO_ACCOUNT_PROTECTION_MESSAGE,
            ]);
        }

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * アカウントを削除し、初期デモアカウントの削除を拒否する。
     *
     * @param  Request  $request  アカウント削除リクエスト
     * @return RedirectResponse 削除後のログイン画面、またはプロフィール画面へのリダイレクト
     *
     * @throws ValidationException 現在のパスワードが正しくない場合
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->isDemoAccount()) {
            return Redirect::route('profile.edit')->withErrors([
                'demo_account' => User::DEMO_ACCOUNT_PROTECTION_MESSAGE,
            ]);
        }

        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::route('login');
    }
}
