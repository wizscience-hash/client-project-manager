<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                顧客管理
            </h2>
            <a href="{{ route('customers.import.create') }}" class="inline-flex items-center px-4 py-2 bg-emerald-600 text-white rounded-md font-semibold text-xs hover:bg-emerald-700 transition">
                    CSVインポート
                </a>
            <div class="flex space-x-2">
                <a href="{{ route('export.customers') }}" class="inline-flex items-center px-4 py-2 bg-gray-700 text-white rounded-md font-semibold text-xs hover:bg-gray-600 transition">
                    CSV出力
                </a>
                <a href="{{ route('customers.create') }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 transition">
                    ＋ 新規顧客登録
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- フラッシュメッセージ --}}
            @if (session('status'))
                <div class="bg-green-50 border-l-4 border-green-500 p-4 text-green-700 rounded shadow-sm">
                    {{ session('status') }}
                </div>
            @endif

            {{-- 検索・絞り込みフォーム --}}
            <div class="bg-white p-6 rounded-lg shadow-sm">
                <form method="GET" action="{{ route('customers.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                    <div class="md:col-span-2">
                        <label for="keyword" class="block text-sm font-medium text-gray-700">キーワード検索</label>
                        <input type="text" name="keyword" id="keyword" value="{{ request('keyword') }}"
                               placeholder="会社名・先方担当者名・電話番号"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                    </div>
                    <div>
                        <label for="user_id" class="block text-sm font-medium text-gray-700">自社主担当者</label>
                        <select name="user_id" id="user_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                            <option value="">すべて</option>
                            @foreach ($users as $user)
                                <option value="{{ $user->id }}" @selected(request('user_id') == $user->id)>
                                    {{ $user->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex space-x-2">
                        <button type="submit" class="px-4 py-2 bg-gray-800 text-white text-sm font-medium rounded-md hover:bg-gray-700">
                            検索
                        </button>
                        <a href="{{ route('customers.index') }}" class="px-4 py-2 bg-gray-200 text-gray-700 text-sm font-medium rounded-md hover:bg-gray-300">
                            クリア
                        </a>
                    </div>
                </form>
            </div>

            {{-- 顧客一覧テーブル --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">会社名</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">先方担当者</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">電話番号 / メール</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">自社担当</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">操作</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse ($customers as $customer)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <a href="{{ route('customers.show', $customer) }}" class="text-indigo-600 hover:text-indigo-900 font-semibold">
                                            {{ $customer->company_name }}
                                        </a>
                                        @if ($customer->address1)
                                            <div class="text-xs text-gray-500 mt-0.5">{{ $customer->address1 }}</div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                        @if ($customer->department)
                                            <div class="text-xs text-gray-500">{{ $customer->department }}</div>
                                        @endif
                                        {{ $customer->contact_name ? $customer->contact_name . ' ' . $customer->honorific : '-' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                        <div>{{ $customer->phone ?? '-' }}</div>
                                        <div class="text-xs text-gray-500">{{ $customer->email ?? '' }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                        {{ $customer->user?->name ?? '未設定' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-2">
                                        <a href="{{ route('customers.show', $customer) }}" class="text-gray-600 hover:text-gray-900">詳細</a>
                                        <a href="{{ route('customers.edit', $customer) }}" class="text-indigo-600 hover:text-indigo-900">編集</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-8 text-center text-gray-500 text-sm">
                                        該当する顧客データがありません。
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($customers->hasPages())
                    <div class="px-6 py-4 border-t border-gray-200">
                        {{ $customers->links() }}
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
