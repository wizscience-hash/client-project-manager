<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                顧客詳細：{{ $customer->company_name }}
            </h2>
            <div class="flex space-x-2">
                <a href="{{ route('customers.index') }}" class="px-4 py-2 bg-gray-200 text-gray-700 text-xs font-semibold rounded-md hover:bg-gray-300">
                    一覧へ戻る
                </a>
                <a href="{{ route('customers.edit', $customer) }}" class="px-4 py-2 bg-indigo-600 text-white text-xs font-semibold rounded-md hover:bg-indigo-700">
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
                <h3 class="text-lg font-medium text-gray-900 border-b pb-3 mb-4">基本情報</h3>
                <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-4 text-sm">
                    <div>
                        <dt class="text-gray-500">会社名</dt>
                        <dd class="mt-1 font-semibold text-gray-900">{{ $customer->company_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">自社主担当者</dt>
                        <dd class="mt-1 text-gray-900">{{ $customer->user?->name ?? '未設定' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">先方部署・担当者</dt>
                        <dd class="mt-1 text-gray-900">
                            {{ $customer->department ? $customer->department . ' / ' : '' }}
                            {{ $customer->contact_name ? $customer->contact_name . ' ' . $customer->honorific : '-' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">電話番号 / メール</dt>
                        <dd class="mt-1 text-gray-900">
                            {{ $customer->phone ?? '-' }}
                            @if ($customer->email)
                                <span class="text-gray-400 mx-1">/</span> {{ $customer->email }}
                            @endif
                        </dd>
                    </div>
                    <div class="md:col-span-2">
                        <dt class="text-gray-500">所在地</dt>
                        <dd class="mt-1 text-gray-900">
                            @if ($customer->formatted_postal_code)
                                〒{{ $customer->formatted_postal_code }}<br>
                            @endif
                            {{ $customer->address1 ?? '-' }}
                            @if ($customer->address2)
                                <br>{{ $customer->address2 }}
                            @endif
                        </dd>
                    </div>
                    <div class="md:col-span-2">
                        <dt class="text-gray-500">社内共有メモ</dt>
                        <dd class="mt-1 text-gray-900 whitespace-pre-wrap bg-gray-50 p-3 rounded">{{ $customer->notes ?? '（メモなし）' }}</dd>
                    </div>
                </dl>

                {{-- 論理削除ボタン --}}
                <div class="mt-6 pt-4 border-t flex justify-end">
                    <form method="POST" action="{{ route('customers.destroy', $customer) }}" onsubmit="return confirm('この顧客を削除（ゴミ箱へ移動）しますか？');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-4 py-2 bg-red-600 text-white text-xs font-semibold rounded-md hover:bg-red-700">
                            この顧客を削除する
                        </button>
                    </form>
                </div>
            </div>

            {{-- 関連案件一覧 --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 border-b pb-3 mb-4">関連案件（{{ $customer->projects->count() }}件）</h3>
                @if ($customer->projects->isEmpty())
                    <p class="text-sm text-gray-500">登録されている案件はありません。</p>
                @else
                    <ul class="divide-y divide-gray-200 text-sm">
                        @foreach ($customer->projects as $project)
                            <li class="py-3 flex justify-between">
                                <span class="font-medium text-gray-800">{{ $project->title }}</span>
                                <span class="text-gray-500">予算: ¥{{ number_format($project->budget ?? 0) }} / 納期: {{ $project->due_date?->format('Y-m-d') ?? '-' }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
