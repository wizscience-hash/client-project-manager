<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            ゴミ箱（削除済みデータの復元）
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">

            @if (session('status'))
                <div class="bg-green-50 border-l-4 border-green-500 p-4 text-green-700 rounded shadow-sm">
                    {{ session('status') }}
                </div>
            @endif

            {{-- 1. 削除済み帳票（見積書・請求書） --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 border-b pb-3 mb-4">
                    削除済みの見積書・請求書（{{ $trashedDocuments->count() }}件）
                </h3>
                @if ($trashedDocuments->isEmpty())
                    <p class="text-sm text-gray-500">削除済みの帳票はありません。</p>
                @else
                    <ul class="divide-y divide-gray-200 text-sm">
                        @foreach ($trashedDocuments as $doc)
                            <li class="py-3 flex justify-between items-center">
                                <div>
                                    <span class="font-semibold text-gray-800">{{ $doc->document_number }}：{{ $doc->title }}</span>
                                    <span class="text-xs text-gray-500 ml-2">（顧客: {{ $doc->customer?->company_name ?? '-' }} / 削除日: {{ $doc->deleted_at->format('Y-m-d H:i') }}）</span>
                                </div>
                                <form method="POST" action="{{ route('trash.restore', ['type' => 'document', 'id' => $doc->id]) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="px-3 py-1.5 bg-indigo-600 text-white text-xs font-semibold rounded hover:bg-indigo-700">
                                        復元する
                                    </button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            {{-- 2. 削除済み案件 --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 border-b pb-3 mb-4">
                    削除済みの案件（{{ $trashedProjects->count() }}件）
                </h3>
                @if ($trashedProjects->isEmpty())
                    <p class="text-sm text-gray-500">削除済みの案件はありません。</p>
                @else
                    <ul class="divide-y divide-gray-200 text-sm">
                        @foreach ($trashedProjects as $project)
                            <li class="py-3 flex justify-between items-center">
                                <div>
                                    <span class="font-semibold text-gray-800">{{ $project->title }}</span>
                                    <span class="text-xs text-gray-500 ml-2">（顧客: {{ $project->customer?->company_name ?? '-' }} / 削除日: {{ $project->deleted_at->format('Y-m-d H:i') }}）</span>
                                </div>
                                <form method="POST" action="{{ route('trash.restore', ['type' => 'project', 'id' => $project->id]) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="px-3 py-1.5 bg-indigo-600 text-white text-xs font-semibold rounded hover:bg-indigo-700">
                                        復元する
                                    </button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            {{-- 3. 削除済み顧客 --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 border-b pb-3 mb-4">
                    削除済みの顧客（{{ $trashedCustomers->count() }}件）
                </h3>
                @if ($trashedCustomers->isEmpty())
                    <p class="text-sm text-gray-500">削除済みの顧客はありません。</p>
                @else
                    <ul class="divide-y divide-gray-200 text-sm">
                        @foreach ($trashedCustomers as $customer)
                            <li class="py-3 flex justify-between items-center">
                                <div>
                                    <span class="font-semibold text-gray-800">{{ $customer->company_name }}</span>
                                    <span class="text-xs text-gray-500 ml-2">（削除日: {{ $customer->deleted_at->format('Y-m-d H:i') }}）</span>
                                </div>
                                <form method="POST" action="{{ route('trash.restore', ['type' => 'customer', 'id' => $customer->id]) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="px-3 py-1.5 bg-indigo-600 text-white text-xs font-semibold rounded hover:bg-indigo-700">
                                        復元する
                                    </button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
