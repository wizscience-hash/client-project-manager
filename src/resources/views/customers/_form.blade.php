<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    {{-- 会社名 --}}
    <div class="md:col-span-2">
        <label for="company_name" class="block text-sm font-medium text-gray-700">
            取引先会社名 <span class="text-red-500">*</span>
        </label>
        <input type="text" name="company_name" id="company_name"
               value="{{ old('company_name', $customer->company_name ?? '') }}" required
               placeholder="例：株式会社サンプル商事"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
        @error('company_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    {{-- 先方部署名 --}}
    <div>
        <label for="department" class="block text-sm font-medium text-gray-700">先方部署名</label>
        <input type="text" name="department" id="department"
               value="{{ old('department', $customer->department ?? '') }}"
               placeholder="例：営業部"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
        @error('department') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    {{-- 先方担当者名 ＋ 敬称 --}}
    <div class="grid grid-cols-3 gap-2">
        <div class="col-span-2">
            <label for="contact_name" class="block text-sm font-medium text-gray-700">先方担当者名</label>
            <input type="text" name="contact_name" id="contact_name"
                   value="{{ old('contact_name', $customer->contact_name ?? '') }}"
                   placeholder="例：鈴木 一郎"
                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
            @error('contact_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="honorific" class="block text-sm font-medium text-gray-700">敬称</label>
            <select name="honorific" id="honorific" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                <option value="御中" @selected(old('honorific', $customer->honorific ?? '御中') === '御中')>御中</option>
                <option value="様" @selected(old('honorific', $customer->honorific ?? '御中') === '様')>様</option>
            </select>
        </div>
    </div>

    {{-- 郵便番号 --}}
    <div>
        <label for="postal_code" class="block text-sm font-medium text-gray-700">
            郵便番号 <span class="text-xs text-gray-400">（ハイフン有無どちらでも可）</span>
        </label>
        <input type="text" name="postal_code" id="postal_code"
               value="{{ old('postal_code', $customer->formatted_postal_code ?? '') }}"
               placeholder="例：830-0001"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
        @error('postal_code') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    {{-- 自社主担当者 --}}
    <div>
        <label for="user_id" class="block text-sm font-medium text-gray-700">自社主担当者</label>
        <select name="user_id" id="user_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
            <option value="">未設定</option>
            @foreach ($users as $user)
                <option value="{{ $user->id }}" @selected(old('user_id', $customer->user_id ?? auth()->id()) == $user->id)>
                    {{ $user->name }} {{ $user->department ? "({$user->department})" : '' }}
                </option>
            @endforeach
        </select>
        @error('user_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    {{-- 住所1 --}}
    <div class="md:col-span-2">
        <label for="address1" class="block text-sm font-medium text-gray-700">住所1（都道府県・市区町村・番地）</label>
        <input type="text" name="address1" id="address1"
               value="{{ old('address1', $customer->address1 ?? '') }}"
               placeholder="例：福岡県久留米市中央町1-1"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
        @error('address1') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    {{-- 住所2 --}}
    <div class="md:col-span-2">
        <label for="address2" class="block text-sm font-medium text-gray-700">
            住所2（建物名・階数・部屋番号）<span class="text-xs text-gray-400">※帳票の2行目に印字されます</span>
        </label>
        <input type="text" name="address2" id="address2"
               value="{{ old('address2', $customer->address2 ?? '') }}"
               placeholder="例：ビジネスセンタービル 4F"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
        @error('address2') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    {{-- 電話番号 --}}
    <div>
        <label for="phone" class="block text-sm font-medium text-gray-700">電話番号</label>
        <input type="text" name="phone" id="phone"
               value="{{ old('phone', $customer->phone ?? '') }}"
               placeholder="例：0942-00-0000"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
        @error('phone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    {{-- メールアドレス --}}
    <div>
        <label for="email" class="block text-sm font-medium text-gray-700">メールアドレス</label>
        <input type="email" name="email" id="email"
               value="{{ old('email', $customer->email ?? '') }}"
               placeholder="例：info@example.com"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
        @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    {{-- 社内共有メモ --}}
    <div class="md:col-span-2">
        <label for="notes" class="block text-sm font-medium text-gray-700">社内共有メモ（締め日・支払サイト・注意事項など）</label>
        <textarea name="notes" id="notes" rows="3"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">{{ old('notes', $customer->notes ?? '') }}</textarea>
        @error('notes') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>
</div>
