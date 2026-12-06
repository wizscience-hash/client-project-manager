<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            自社情報設定（帳票印字情報）
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">

            @if (session('status'))
                <div class="mb-6 bg-green-50 border-l-4 border-green-500 p-4 text-green-700 rounded shadow-sm">
                    {{ session('status') }}
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <p class="text-sm text-gray-500 mb-6">
                    ここで登録した内容は、見積書・請求書（PDF）の差出人欄および振込先欄に自動で印字されます。
                </p>

                <form method="POST" action="{{ route('company-profile.update') }}" enctype="multipart/form-data" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        {{-- 自社名 --}}
                        <div class="md:col-span-2">
                            <label for="company_name" class="block text-sm font-medium text-gray-700">
                                自社名・屋号 <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="company_name" id="company_name"
                                   value="{{ old('company_name', $profile->company_name) }}" required
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                            @error('company_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>

                        {{-- 郵便番号 --}}
                        <div>
                            <label for="postal_code" class="block text-sm font-medium text-gray-700">
                                郵便番号 <span class="text-xs text-gray-400">（ハイフン有無どちらでも可）</span>
                            </label>
                            <input type="text" name="postal_code" id="postal_code"
                                   value="{{ old('postal_code', $profile->formatted_postal_code) }}"
                                   placeholder="例：830-0001"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                            @error('postal_code') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>

                        {{-- インボイス登録番号 --}}
                        <div>
                            <label for="invoice_number" class="block text-sm font-medium text-gray-700">
                                適格請求書発行事業者登録番号
                            </label>
                            <input type="text" name="invoice_number" id="invoice_number"
                                   value="{{ old('invoice_number', $profile->invoice_number) }}"
                                   placeholder="例：T1234567890123"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                            @error('invoice_number') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>

                        {{-- 所在地1 --}}
                        <div class="md:col-span-2">
                            <label for="address1" class="block text-sm font-medium text-gray-700">所在地1（都道府県・市区町村・番地）</label>
                            <input type="text" name="address1" id="address1"
                                   value="{{ old('address1', $profile->address1) }}"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                            @error('address1') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>

                        {{-- 所在地2 --}}
                        <div class="md:col-span-2">
                            <label for="address2" class="block text-sm font-medium text-gray-700">
                                所在地2（建物名・階数・部屋番号）<span class="text-xs text-gray-400">※帳票の2行目に印字されます</span>
                            </label>
                            <input type="text" name="address2" id="address2"
                                   value="{{ old('address2', $profile->address2) }}"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                            @error('address2') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>

                        {{-- 代表電話番号 --}}
                        <div>
                            <label for="phone" class="block text-sm font-medium text-gray-700">代表電話番号</label>
                            <input type="text" name="phone" id="phone"
                                   value="{{ old('phone', $profile->phone) }}"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                            @error('phone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>

                        {{-- 代表メールアドレス --}}
                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700">代表メールアドレス</label>
                            <input type="email" name="email" id="email"
                                   value="{{ old('email', $profile->email) }}"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                            @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>

                        {{-- 振込先口座情報 --}}
                        <div class="md:col-span-2">
                            <label for="bank_info" class="block text-sm font-medium text-gray-700">
                                振込先口座情報 <span class="text-xs text-gray-400">※請求書に印字されます</span>
                            </label>
                            <textarea name="bank_info" id="bank_info" rows="3"
                                      placeholder="例：〇〇銀行 〇〇支店&#10;普通 1234567&#10;カ）サンプルシステムズ"
                                      class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">{{ old('bank_info', $profile->bank_info) }}</textarea>
                            @error('bank_info') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>

                        {{-- 社判・ロゴ画像 --}}
                        <div class="md:col-span-2">
                            <label for="logo" class="block text-sm font-medium text-gray-700">
                                社判・ロゴ画像 <span class="text-xs text-gray-400">（PNG / JPG、最大2MB）</span>
                            </label>
                            @if ($profile->logo_path)
                                <div class="mt-2 mb-3 flex items-center space-x-4">
                                    <img src="{{ asset($profile->logo_path) }}" alt="社判・ロゴ" class="h-16 border rounded p-1 bg-gray-50">
                                    <label class="inline-flex items-center text-sm text-red-600">
                                        <input type="checkbox" name="remove_logo" value="1" class="rounded border-gray-300 text-red-600 shadow-sm focus:ring-red-500 mr-1.5">
                                        現在の画像を削除する
                                    </label>
                                </div>
                            @endif
                            <input type="file" name="logo" id="logo" accept="image/png,image/jpeg"
                                   class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                            @error('logo') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="flex items-center justify-end pt-4 border-t">
                        <button type="submit" class="px-6 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700">
                            自社情報を保存する
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</x-app-layout>
