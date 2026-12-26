<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            社内担当者管理（管理者専用）
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <div role="note" class="bg-amber-50 border-l-4 border-amber-500 p-4 text-sm text-amber-800 rounded shadow-sm">
                デモ環境の初期アカウント（demo-admin@systemhousewise.jp、demo-member@systemhousewise.jp）は、認証情報の変更および削除ができません。
            </div>

            @if (session('status'))
                <div class="bg-green-50 border-l-4 border-green-500 p-4 text-green-700 rounded shadow-sm">{{ session('status') }}</div>
            @endif
            @if (session('error'))
                <div class="bg-red-50 border-l-4 border-red-500 p-4 text-red-700 rounded shadow-sm">{{ session('error') }}</div>
            @endif

            {{-- 新規担当者追加フォーム --}}
            <div class="bg-white p-6 rounded-lg shadow-sm">
                <h3 class="text-base font-semibold text-gray-900 border-b pb-3 mb-4">新規社内担当者の追加</h3>
                <form method="POST" action="{{ route('users.store') }}" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-gray-700">氏名 <span class="text-red-500">*</span></label>
                        <input type="text" name="name" value="{{ old('name') }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                        @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">メールアドレス <span class="text-red-500">*</span></label>
                        <input type="email" name="email" value="{{ old('email') }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                        @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">部署・役職</label>
                        <input type="text" name="department" value="{{ old('department') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">権限 <span class="text-red-500">*</span></label>
                        <select name="role" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                            <option value="member">一般担当者（member）</option>
                            <option value="admin">管理者（admin）</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">初期パスワード <span class="text-red-500">*</span></label>
                        <input type="password" name="password" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                        @error('password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">パスワード（確認） <span class="text-red-500">*</span></label>
                        <input type="password" name="password_confirmation" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                    </div>
                    <div class="md:col-span-3 flex justify-end pt-2">
                        <button type="submit" class="px-5 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700">担当者を追加する</button>
                    </div>
                </form>
            </div>

            {{-- 担当者一覧 --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500">氏名</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500">メール / 部署</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500">権限</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500">操作</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @foreach ($users as $u)
                            <tr>
                                <td class="px-6 py-4 font-semibold text-gray-900">{{ $u->name }}</td>
                                <td class="px-6 py-4 text-gray-700">
                                    <div>{{ $u->email }}</div>
                                    <div class="text-xs text-gray-400">{{ $u->department ?? '-' }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="px-2 py-0.5 text-xs rounded font-semibold {{ $u->isAdmin() ? 'bg-purple-100 text-purple-800' : 'bg-gray-100 text-gray-700' }}">
                                        {{ $u->isAdmin() ? '管理者' : '一般' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    @if ($u->isDemoAccount())
                                        <span class="text-xs text-gray-400">デモ保護対象</span>
                                    @elseif ($u->id !== auth()->id())
                                        <form method="POST" action="{{ route('users.destroy', $u) }}" onsubmit="return confirm('担当者「{{ $u->name }}」を無効化しますか？');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:underline text-xs font-semibold">無効化</button>
                                        </form>
                                    @else
                                        <span class="text-xs text-gray-400">ログイン中</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

        </div>
    </div>
</x-app-layout>
