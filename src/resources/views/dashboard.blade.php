<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            ダッシュボード
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- サマリーカード4枚 --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <div class="bg-white p-6 rounded-lg shadow-sm border-l-4 border-indigo-600">
                    <div class="text-xs font-medium text-gray-500">今月の請求合計（税込）</div>
                    <div class="mt-2 text-2xl font-bold text-gray-900">¥{{ number_format($monthlyInvoiceTotal) }}</div>
                </div>
                <div class="bg-white p-6 rounded-lg shadow-sm border-l-4 border-amber-500">
                    <div class="text-xs font-medium text-gray-500">未入金（送付済）請求</div>
                    <div class="mt-2 text-2xl font-bold text-amber-600">
                        {{ $unpaidInvoices->count() }}件
                        <span class="text-sm font-normal text-gray-600">（¥{{ number_format($unpaidInvoices->sum('total_amount')) }}）</span>
                    </div>
                </div>
                <div class="bg-white p-6 rounded-lg shadow-sm border-l-4 border-blue-500">
                    <div class="text-xs font-medium text-gray-500">進行中の案件数</div>
                    <div class="mt-2 text-2xl font-bold text-gray-900">{{ $inProgressProjectCount }}件</div>
                </div>
                <div class="bg-white p-6 rounded-lg shadow-sm border-l-4 border-emerald-500">
                    <div class="text-xs font-medium text-gray-500">登録顧客数</div>
                    <div class="mt-2 text-2xl font-bold text-gray-900">{{ $customerCount }}社</div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {{-- 未入金（入金待ち）請求書一覧 --}}
                <div class="bg-white p-6 rounded-lg shadow-sm">
                    <div class="flex justify-between items-center border-b pb-3 mb-4">
                        <h3 class="text-base font-semibold text-gray-900">未入金（送付済）の請求書</h3>
                        <a href="{{ route('documents.index', ['type' => 'invoice', 'status' => 'sent']) }}" class="text-xs text-indigo-600 hover:underline">すべて見る</a>
                    </div>
                    @if ($unpaidInvoices->isEmpty())
                        <p class="text-sm text-gray-500">現在、未入金の請求書はありません。</p>
                    @else
                        <ul class="divide-y divide-gray-200 text-sm">
                            @foreach ($unpaidInvoices as $inv)
                                <li class="py-3 flex justify-between items-center">
                                    <div>
                                        <a href="{{ route('documents.show', $inv) }}" class="font-semibold text-indigo-600 hover:underline">
                                            {{ $inv->document_number }}：{{ $inv->title }}
                                        </a>
                                        <div class="text-xs text-gray-500">
                                            {{ $inv->customer?->company_name ?? '-' }} / 支払期限: {{ $inv->due_date?->format('Y-m-d') ?? '未設定' }}
                                        </div>
                                    </div>
                                    <div class="font-bold text-gray-900">¥{{ number_format($inv->total_amount) }}</div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                {{-- 最近更新された帳票 --}}
                <div class="bg-white p-6 rounded-lg shadow-sm">
                    <div class="flex justify-between items-center border-b pb-3 mb-4">
                        <h3 class="text-base font-semibold text-gray-900">最近の帳票（見積書・請求書）</h3>
                        <a href="{{ route('documents.index') }}" class="text-xs text-indigo-600 hover:underline">一覧へ</a>
                    </div>
                    @if ($recentDocuments->isEmpty())
                        <p class="text-sm text-gray-500">帳票はまだありません。</p>
                    @else
                        <ul class="divide-y divide-gray-200 text-sm">
                            @foreach ($recentDocuments as $doc)
                                <li class="py-3 flex justify-between items-center">
                                    <div>
                                        <span class="px-2 py-0.5 text-xs rounded font-medium mr-1 {{ $doc->isEstimate() ? 'bg-indigo-100 text-indigo-800' : 'bg-emerald-100 text-emerald-800' }}">
                                            {{ $doc->isEstimate() ? '見積' : '請求' }}
                                        </span>
                                        <a href="{{ route('documents.show', $doc) }}" class="font-semibold text-gray-800 hover:text-indigo-600">
                                            {{ $doc->title }}
                                        </a>
                                        <div class="text-xs text-gray-500 mt-0.5">{{ $doc->customer?->company_name ?? '-' }}（{{ $statuses[$doc->status] ?? $doc->status }}）</div>
                                    </div>
                                    <div class="font-medium text-gray-900">¥{{ number_format($doc->total_amount) }}</div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
