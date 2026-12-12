<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * 管理者向けの社内担当者管理を処理するコントローラー。
 */
class UserController extends Controller
{
    public function index(): View
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $users = User::orderBy('id')->get();
        return view('users.index', compact('users'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $validated = $request->validate([
            'name'       => ['required', 'string', 'max:255'],
            'email'      => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'department' => ['nullable', 'string', 'max:100'],
            'role'       => ['required', 'in:admin,member'],
            'password'   => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        User::create([
            'name'       => trim($validated['name']),
            'email'      => $validated['email'],
            'department' => $validated['department'] ? trim($validated['department']) : null,
            'role'       => $validated['role'],
            'password'   => Hash::make($validated['password']),
        ]);

        return redirect()->route('users.index')->with('status', '社内担当者を追加しました。');
    }

    /**
     * 担当者を論理削除し、初期デモアカウントの削除を拒否する。
     *
     * @param  User  $user  削除対象の担当者
     * @return RedirectResponse 担当者一覧へのリダイレクト
     *
     * @throws HttpException 管理者以外が実行した場合
     */
    public function destroy(User $user): RedirectResponse
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        if ($user->isDemoAccount()) {
            return redirect()->route('users.index')->with('error', User::DEMO_ACCOUNT_PROTECTION_MESSAGE);
        }

        if ($user->id === Auth::id()) {
            return redirect()->route('users.index')->with('error', 'ログイン中の自分自身は削除できません。');
        }

        $user->delete(); // SoftDeletes（論理削除）
        return redirect()->route('users.index')->with('status', '担当者「' . $user->name . '」を無効化（論理削除）しました。');
    }
}
