<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                案件データのCSV一括インポート
            </h2>
            <a href="{{ route('projects.index') }}" class="px-4 py-2 bg-gray-200 text-gray-700 text-xs font-semibold rounded-md hover:bg-gray-300">
                案件一覧へ戻る
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- 1. 手順とテンプレートダウンロード --}}
            <div class="bg-white p-6 rounded-lg shadow-sm space-y-4">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 border-b pb-4">
                    <div>
                        <h3 class="text-base font-semibold text-gray-900">安全な2段階インポート手順</h3>
                        <p class="text-sm text-gray-600 mt-1">
                            取引先会社名で既存の顧客マスタと自動紐づけを行います（未登録の顧客がある場合は先に顧客登録を行ってください）。<strong>「① 事前チェックを実行」</strong>でエラーや日付・予算の自動補正を確認したあと、そのまま本登録できます。
                        </p>
                    </div>
                    <a href="{{ route('projects.import.template') }}" class="shrink-0 inline-flex items-center px-4 py-2 bg-gray-800 text-white text-xs font-semibold rounded-md hover:bg-gray-700">
                        ひな形CSVをダウンロード
                    </a>
                </div>

                {{-- アップロードフォーム --}}
                <form method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div>
                        <label for="csv_file" class="block text-sm font-medium text-gray-700">
                            CSVファイルを選択 <span class="text-red-500">*</span>
                        </label>
                        <input type="file" name="csv_file" id="csv_file" accept=".csv,text/csv" required
                               class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                        @error('csv_file')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <button type="submit" formaction="{{ route('projects.import.check') }}"
                                class="px-5 py-2.5 bg-amber-600 text-white text-sm font-semibold rounded-md hover:bg-amber-700">
                            ① 事前チェックを実行（DBには保存しません）
                        </button>
                        <button type="submit" formaction="{{ route('projects.import.store') }}"
                                onclick="return confirm('選択したCSVの内容でデータベースへ一括登録・更新を実行しますか？');"
                                class="px-5 py-2.5 bg-indigo-600 text-white text-sm font-semibold rounded-md hover:bg-indigo-700">
                            ② 本登録を実行（DBへ一括反映）
                        </button>
                    </div>
                </form>
            </div>
            {{-- 2. バリデーションエラー表示 --}}
            @if (session('import_errors'))
                <div class="bg-red-50 border-l-4 border-red-500 p-5 rounded shadow-sm">
                    <h4 class="text-sm font-bold text-red-800 mb-2">
                        エラーが検出されました（{{ count(session('import_errors')) }}件）— 修正するまで登録できません
                    </h4>
                    <ul class="list-disc list-inside text-xs text-red-700 space-y-1 max-h-60 overflow-y-auto">
                        @foreach (session('import_errors') as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- 3. 自動正規化（サニタイズ）の警告・変換ログ表示 --}}
            @if (session('import_warnings'))
                <div class="bg-amber-50 border-l-4 border-amber-500 p-5 rounded shadow-sm">
                    <h4 class="text-sm font-bold text-amber-800 mb-2">
                        自動補正・警告ログ（{{ count(session('import_warnings')) }}件）— 以下の内容で自動変換されます
                    </h4>
                    <ul class="list-disc list-inside text-xs text-amber-800 space-y-1 max-h-60 overflow-y-auto">
                        @foreach (session('import_warnings') as $warn)
                            <li>{{ $warn }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- 4. 事前チェック結果プレビュー ＆ そのまま本登録 ／ サニタイズ済みCSVダウンロード --}}
            @if (session('check_done'))
                @php
                    $statusLabels = \App\Http\Controllers\ProjectController::STATUS_LABELS;
                @endphp
                <div class="bg-white p-6 rounded-lg shadow-sm space-y-4">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 border-b pb-4">
                        <div>
                            <h3 class="text-base font-semibold text-gray-900">
                                事前チェック結果（正常データ：{{ count(session('preview_records', [])) }}件）
                            </h3>
                            @if (session('project_csv_filename'))
                                <p class="text-xs text-indigo-700 font-semibold mt-1">
                                    チェック済みファイル：{{ session('project_csv_filename') }}（エラーなし・そのまま本登録可能です）
                                </p>
                            @else
                                <p class="text-xs text-red-600 mt-1">
                                    エラーが含まれているため、そのまま本登録はできません。CSVを修正して再チェックしてください。
                                </p>
                            @endif
                        </div>

                        @if (session('project_csv_filename') && !empty(session('preview_records')))
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <a href="{{ route('projects.import.download-sanitized') }}"
                                   class="inline-flex items-center px-4 py-2 bg-gray-700 text-white text-xs font-semibold rounded-md hover:bg-gray-600">
                                    サニタイズ済みCSVをダウンロード
                                </a>
                                <form method="POST" action="{{ route('projects.import.store-checked') }}"
                                      onsubmit="return confirm('「{{ session('project_csv_filename') }}」のチェック済みデータ（{{ count(session('preview_records')) }}件）をそのまま本登録しますか？');">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center px-5 py-2 bg-emerald-600 text-white text-xs font-semibold rounded-md hover:bg-emerald-700 shadow-sm">
                                        ✓ この内容でそのまま本登録を実行
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>

                    @if (!empty(session('preview_records')))
                        <div class="overflow-x-auto border rounded">
                            <table class="min-w-full divide-y divide-gray-200 text-xs">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-3 py-2 text-left text-gray-500">区分</th>
                                        <th class="px-3 py-2 text-left text-gray-500">取引先顧客</th>
                                        <th class="px-3 py-2 text-left text-gray-500">案件名</th>
                                        <th class="px-3 py-2 text-left text-gray-500">ステータス</th>
                                        <th class="px-3 py-2 text-left text-gray-500">開始日 / 納期</th>
                                        <th class="px-3 py-2 text-right text-gray-500">予定予算</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white">
                                    @foreach (session('preview_records') as $rec)
                                        <tr>
                                            <td class="px-3 py-2 whitespace-nowrap font-semibold {{ $rec['id'] ? 'text-blue-600' : 'text-emerald-600' }}">
                                                {{ $rec['id'] ? "更新(ID:{$rec['id']})" : '新規' }}
                                            </td>
                                            <td class="px-3 py-2 text-gray-700">{{ $rec['customer_name'] }}</td>
                                            <td class="px-3 py-2 font-medium text-gray-900">{{ $rec['title'] }}</td>
                                            <td class="px-3 py-2 text-gray-700">{{ $statusLabels[$rec['status']] ?? $rec['status'] }}</td>
                                            <td class="px-3 py-2 text-gray-700">{{ $rec['start_date'] ?? '-' }} ～ {{ $rec['due_date'] ?? '-' }}</td>
                                            <td class="px-3 py-2 text-right text-gray-700">
                                                {{ $rec['budget'] !== null ? '¥' . number_format($rec['budget']) : '-' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
