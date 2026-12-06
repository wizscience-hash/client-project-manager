<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ $document->isEstimate() ? '見積書' : '請求書' }}詳細：{{ $document->document_number }}
            </h2>
            <div class="flex space-x-2">
                <a href="{{ route('documents.index') }}" class="px-4 py-2 bg-gray-200 text-gray-700 text-xs font-semibold rounded-md hover:bg-gray-300">一覧へ戻る</a>
                <a href="{{ route('documents.pdf', $document) }}" target="_blank" class="px-4 py-2 bg-rose-600 text-white text-xs font-semibold rounded-md hover:bg-rose-700">
                    PDF出力
                </a>
                @if ($document->isEstimate())
                    <form method="POST" action="{{ route('documents.duplicate-to-invoice', $document) }}" onsubmit="return confirm('この見積書の内容をコピーして請求書の下書きを作成しますか？');">
                        @csrf
                        <button type="submit" class="px-4 py-2 bg-emerald-600 text-white text-xs font-semibold rounded-md hover:bg-emerald-700">
                            請求書へ変換（複製）
                        </button>
                    </form>
                @endif
                <a href="{{ route('documents.edit', $document) }}" class="px-4 py-2 bg-indigo-600 text-white text-xs font-semibold rounded-md hover:bg-indigo-700">編集する</a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('status'))
                <div class="bg-green-50 border-l-4 border-green-500 p-4 text-green-700 rounded shadow-sm">{{ session('status') }}</div>
            @endif

            {{-- 参照元見積・派生請求の相互リンク --}}
            @if ($document->sourceDocument)
                <div class="bg-blue-50 border-l-4 border-blue-500 p-4 text-sm text-blue-800 rounded">
                    参照元の見積書：
                    <a href="{{ route('documents.show', $document->sourceDocument) }}" class="font-semibold underline">
                        {{ $document->sourceDocument->document_number }}（{{ $document->sourceDocument->title }} / 税込 ¥{{ number_format($document->sourceDocument->total_amount) }}）
                    </a>
                </div>
            @endif
            @if ($document->derivedDocuments->isNotEmpty())
                <div class="bg-emerald-50 border-l-4 border-emerald-500 p-4 text-sm text-emerald-800 rounded">
                    この見積書から作成された請求書：
                    @foreach ($document->derivedDocuments as $derived)
                        <a href="{{ route('documents.show', $derived) }}" class="font-semibold underline ml-2">
                            {{ $derived->document_number }}（税込 ¥{{ number_format($derived->total_amount) }}）
                        </a>
                    @endforeach
                </div>
            @endif

            {{-- ヘッダ情報 --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <dl class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                    <div class="md:col-span-2">
                        <dt class="text-gray-500">件名</dt>
                        <dd class="mt-1 text-base font-bold text-gray-900">{{ $document->title }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">ステータス</dt>
                        <dd class="mt-1 font-semibold text-gray-900">{{ $statuses[$document->status] ?? $document->status }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">宛先顧客</dt>
                        <dd class="mt-1 font-semibold text-indigo-600">
                            @if ($document->customer)
                                <a href="{{ route('customers.show', $document->customer) }}">{{ $document->customer->company_name }}</a>
                            @else
                                （削除済み顧客）
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">関連案件</dt>
                        <dd class="mt-1 text-gray-900">{{ $document->project?->title ?? '（指定なし）' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">発行担当者</dt>
                        <dd class="mt-1 text-gray-900">{{ $document->user?->name ?? '未設定' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">発行日</dt>
                        <dd class="mt-1 text-gray-900">{{ $document->issue_date->format('Y-m-d') }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">{{ $document->isEstimate() ? '見積有効期限' : 'お支払期限' }}</dt>
                        <dd class="mt-1 text-gray-900">{{ $document->due_date?->format('Y-m-d') ?? '-' }}</dd>
                    </div>
                </dl>
            </div>

            {{-- 明細テーブル --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">明細一覧</h3>
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">品目・作業内容</th>
                            <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">数量</th>
                            <th class="px-4 py-2 text-center text-xs font-medium text-gray-500">単位</th>
                            <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">単価</th>
                            <th class="px-4 py-2 text-center text-xs font-medium text-gray-500">税率</th>
                            <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">金額（税抜）</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach ($document->items as $item)
                            <tr>
                                <td class="px-4 py-3 text-gray-900">{{ $item->item_name }}</td>
                                <td class="px-4 py-3 text-right text-gray-700">{{ rtrim(rtrim(number_format($item->quantity, 2), '0'), '.') }}</td>
                                <td class="px-4 py-3 text-center text-gray-700">{{ $item->unit ?? '-' }}</td>
                                <td class="px-4 py-3 text-right text-gray-700">¥{{ number_format($item->unit_price) }}</td>
                                <td class="px-4 py-3 text-center text-gray-700">{{ $item->tax_rate }}%</td>
                                <td class="px-4 py-3 text-right font-medium text-gray-900">¥{{ number_format($item->amount) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                {{-- 合計欄 --}}
                <div class="mt-6 flex justify-end">
                    <dl class="w-64 space-y-2 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-gray-500">税抜小計</dt>
                            <dd class="font-medium text-gray-900">¥{{ number_format($document->subtotal) }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-500">消費税額</dt>
                            <dd class="font-medium text-gray-900">¥{{ number_format($document->tax_amount) }}</dd>
                        </div>
                        <div class="flex justify-between border-t pt-2 text-base font-bold">
                            <dt class="text-gray-900">税込合計金額</dt>
                            <dd class="text-indigo-600">¥{{ number_format($document->total_amount) }}</dd>
                        </div>
                    </dl>
                </div>

                @if ($document->notes)
                    <div class="mt-6 pt-4 border-t">
                        <h4 class="text-xs font-medium text-gray-500 mb-1">備考欄</h4>
                        <p class="text-sm text-gray-800 whitespace-pre-wrap bg-gray-50 p-3 rounded">{{ $document->notes }}</p>
                    </div>
                @endif

                <div class="mt-6 pt-4 border-t flex justify-end">
                    <form method="POST" action="{{ route('documents.destroy', $document) }}" onsubmit="return confirm('この帳票を削除（ゴミ箱へ移動）しますか？');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-4 py-2 bg-red-600 text-white text-xs font-semibold rounded-md hover:bg-red-700">
                            この帳票を削除する
                        </button>
                    </form>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
