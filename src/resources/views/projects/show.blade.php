<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                案件詳細：{{ $project->title }}
            </h2>
            <div class="flex space-x-2">
                <a href="{{ route('projects.index') }}" class="px-4 py-2 bg-gray-200 text-gray-700 text-xs font-semibold rounded-md hover:bg-gray-300">
                    一覧へ戻る
                </a>
                <a href="{{ route('projects.edit', $project) }}" class="px-4 py-2 bg-indigo-600 text-white text-xs font-semibold rounded-md hover:bg-indigo-700">
                    編集する
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('status'))
                <div class="bg-green-50 border-l-4 border-green-500 p-4 text-green-700 rounded shadow-sm">
                    {{ session('status') }}
                </div>
            @endif

            {{-- 基本情報カード --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 border-b pb-3 mb-4">案件情報</h3>
                <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-4 text-sm">
                    <div>
                        <dt class="text-gray-500">取引先顧客</dt>
                        <dd class="mt-1 font-semibold">
                            @if ($project->customer)
                                <a href="{{ route('customers.show', $project->customer) }}" class="text-indigo-600 hover:underline">
                                    {{ $project->customer->company_name }}
                                </a>
                            @else
                                <span class="text-gray-500">（削除済み顧客）</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">進捗ステータス</dt>
                        <dd class="mt-1 font-semibold text-gray-900">
                            {{ $statuses[$project->status] ?? $project->status }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">案件担当者</dt>
                        <dd class="mt-1 text-gray-900">{{ $project->user?->name ?? '未設定' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">予定予算</dt>
                        <dd class="mt-1 text-gray-900">
                            {{ $project->budget !== null ? '¥' . number_format($project->budget) : '-' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">開始予定日</dt>
                        <dd class="mt-1 text-gray-900">{{ $project->start_date?->format('Y-m-d') ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">納期・完了予定日</dt>
                        <dd class="mt-1 text-gray-900">{{ $project->due_date?->format('Y-m-d') ?? '-' }}</dd>
                    </div>
                    <div class="md:col-span-2">
                        <dt class="text-gray-500">案件概要・要件メモ</dt>
                        <dd class="mt-1 text-gray-900 whitespace-pre-wrap bg-gray-50 p-3 rounded">{{ $project->description ?? '（メモなし）' }}</dd>
                    </div>
                </dl>

                {{-- 論理削除ボタン --}}
                <div class="mt-6 pt-4 border-t flex justify-end">
                    <form method="POST" action="{{ route('projects.destroy', $project) }}" onsubmit="return confirm('この案件を削除（ゴミ箱へ移動）しますか？');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-4 py-2 bg-red-600 text-white text-xs font-semibold rounded-md hover:bg-red-700">
                            この案件を削除する
                        </button>
                    </form>
                </div>
            </div>

            {{-- 関連見積書・請求書一覧 --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 border-b pb-3 mb-4">関連帳票（見積書・請求書：{{ $project->documents->count() }}件）</h3>
                @if ($project->documents->isEmpty())
                    <p class="text-sm text-gray-500">この案件に紐づく見積書・請求書はまだありません。</p>
                @else
                    <ul class="divide-y divide-gray-200 text-sm">
                        @foreach ($project->documents as $doc)
                            <li class="py-3 flex justify-between items-center">
                                <div>
                                    <span class="px-2 py-0.5 text-xs rounded font-medium mr-2 {{ $doc->isEstimate() ? 'bg-indigo-100 text-indigo-800' : 'bg-emerald-100 text-emerald-800' }}">
                                        {{ $doc->isEstimate() ? '見積書' : '請求書' }}
                                    </span>
                                    <span class="font-medium text-gray-800">{{ $doc->document_number }}：{{ $doc->title }}</span>
                                </div>
                                <div class="text-gray-600">
                                    税込 ¥{{ number_format($doc->total_amount) }}（発行日: {{ $doc->issue_date->format('Y-m-d') }}）
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
