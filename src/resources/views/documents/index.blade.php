<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                見積書・請求書管理
            </h2>
            <div class="flex space-x-2">
                <a href="{{ route('export.documents') }}" class="px-4 py-2 bg-gray-700 text-white text-xs font-semibold rounded-md hover:bg-gray-600">
                    CSV出力
                </a>
                <a href="{{ route('documents.create', ['type' => 'estimate']) }}" class="px-4 py-2 bg-indigo-600 text-white text-xs font-semibold rounded-md hover:bg-indigo-700">
                    ＋ 見積書作成
                </a>
                <a href="{{ route('documents.create', ['type' => 'invoice']) }}" class="px-4 py-2 bg-emerald-600 text-white text-xs font-semibold rounded-md hover:bg-emerald-700">
                    ＋ 請求書作成
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('status'))
                <div class="bg-green-50 border-l-4 border-green-500 p-4 text-green-700 rounded shadow-sm">
                    {{ session('status') }}
                </div>
            @endif

            {{-- 検索・絞り込みフォーム --}}
            <div class="bg-white p-6 rounded-lg shadow-sm">
                <form method="GET" action="{{ route('documents.index') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4 items-end">
                    <div>
                        <label for="type" class="block text-sm font-medium text-gray-700">帳票種別</label>
                        <select name="type" id="type" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                            <option value="">すべて</option>
                            <option value="estimate" @selected(request('type') === 'estimate')>見積書</option>
                            <option value="invoice" @selected(request('type') === 'invoice')>請求書</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label for="keyword" class="block text-sm font-medium text-gray-700">キーワード</label>
                        <input type="text" name="keyword" id="keyword" value="{{ request('keyword') }}"
                               placeholder="帳票番号・件名・顧客会社名"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                    </div>
                    <div>
                        <label for="status" class="block text-sm font-medium text-gray-700">ステータス</label>
                        <select name="status" id="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                            <option value="">すべて</option>
                            @foreach ($statuses as $key => $label)
                                <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex space-x-2">
                        <button type="submit" class="px-4 py-2 bg-gray-800 text-white text-sm font-medium rounded-md hover:bg-gray-700">検索</button>
                        <a href="{{ route('documents.index') }}" class="px-4 py-2 bg-gray-200 text-gray-700 text-sm font-medium rounded-md hover:bg-gray-300">クリア</a>
                    </div>
                </form>
            </div>

            {{-- 帳票一覧テーブル --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500">種別 / 番号</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500">件名 / 宛先顧客</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500">発行日 / 期限</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500">税込合計</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500">状態</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500">操作</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse ($documents as $doc)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-2 py-0.5 text-xs rounded font-semibold {{ $doc->isEstimate() ? 'bg-indigo-100 text-indigo-800' : 'bg-emerald-100 text-emerald-800' }}">
                                            {{ $doc->isEstimate() ? '見積書' : '請求書' }}
                                        </span>
                                        <div class="text-xs text-gray-500 mt-1">{{ $doc->document_number }}</div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <a href="{{ route('documents.show', $doc) }}" class="text-indigo-600 hover:text-indigo-900 font-semibold">
                                            {{ $doc->title }}
                                        </a>
                                        <div class="text-xs text-gray-500 mt-0.5">{{ $doc->customer?->company_name ?? '（削除済み顧客）' }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                        <div>{{ $doc->issue_date->format('Y-m-d') }}</div>
                                        <div class="text-xs text-gray-400">期限: {{ $doc->due_date?->format('Y-m-d') ?? '-' }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-900 text-right">
                                        ¥{{ number_format($doc->total_amount) }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                        {{ $statuses[$doc->status] ?? $doc->status }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-2">
                                        <a href="{{ route('documents.show', $doc) }}" class="text-gray-600 hover:text-gray-900">詳細</a>
                                        <a href="{{ route('documents.edit', $doc) }}" class="text-indigo-600 hover:text-indigo-900">編集</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-8 text-center text-gray-500 text-sm">該当する帳票がありません。</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($documents->hasPages())
                    <div class="px-6 py-4 border-t border-gray-200">{{ $documents->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
