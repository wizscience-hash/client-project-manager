<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    {{-- 取引先顧客 --}}
    <div class="md:col-span-2">
        <label for="customer_id" class="block text-sm font-medium text-gray-700">
            取引先顧客 <span class="text-red-500">*</span>
        </label>
        <select name="customer_id" id="customer_id" required
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
            <option value="">選択してください</option>
            @foreach ($customers as $customer)
                <option value="{{ $customer->id }}"
                    @selected(old('customer_id', $project->customer_id ?? $selectedCustomerId ?? '') == $customer->id)>
                    {{ $customer->company_name }}
                </option>
            @endforeach
        </select>
        @error('customer_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    {{-- 案件名 --}}
    <div class="md:col-span-2">
        <label for="title" class="block text-sm font-medium text-gray-700">
            案件名 <span class="text-red-500">*</span>
        </label>
        <input type="text" name="title" id="title"
               value="{{ old('title', $project->title ?? '') }}" required
               placeholder="例：コーポレートサイト刷新およびCMS構築"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
        @error('title') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    {{-- 進捗ステータス --}}
    <div>
        <label for="status" class="block text-sm font-medium text-gray-700">
            進捗ステータス <span class="text-red-500">*</span>
        </label>
        <select name="status" id="status" required
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
            @foreach ($statuses as $key => $label)
                <option value="{{ $key }}" @selected(old('status', $project->status ?? 'negotiating') === $key)>
                    {{ $label }}
                </option>
            @endforeach
        </select>
        @error('status') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    {{-- 自社案件担当者 --}}
    <div>
        <label for="user_id" class="block text-sm font-medium text-gray-700">案件担当者</label>
        <select name="user_id" id="user_id"
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
            <option value="">未設定</option>
            @foreach ($users as $user)
                <option value="{{ $user->id }}" @selected(old('user_id', $project->user_id ?? auth()->id()) == $user->id)>
                    {{ $user->name }} {{ $user->department ? "({$user->department})" : '' }}
                </option>
            @endforeach
        </select>
        @error('user_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    {{-- 開始予定日 --}}
    <div>
        <label for="start_date" class="block text-sm font-medium text-gray-700">開始予定日</label>
        <input type="date" name="start_date" id="start_date"
               value="{{ old('start_date', isset($project) && $project->start_date ? $project->start_date->format('Y-m-d') : '') }}"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
        @error('start_date') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    {{-- 納期・完了予定日 --}}
    <div>
        <label for="due_date" class="block text-sm font-medium text-gray-700">納期・完了予定日</label>
        <input type="date" name="due_date" id="due_date"
               value="{{ old('due_date', isset($project) && $project->due_date ? $project->due_date->format('Y-m-d') : '') }}"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
        @error('due_date') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    {{-- 予定予算 --}}
    <div>
        <label for="budget" class="block text-sm font-medium text-gray-700">
            予定予算（円）<span class="text-xs text-gray-400">※税抜目安</span>
        </label>
        <input type="text" name="budget" id="budget"
               value="{{ old('budget', $project->budget ?? '') }}"
               placeholder="例：1000000"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
        @error('budget') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    {{-- 案件概要 --}}
    <div class="md:col-span-2">
        <label for="description" class="block text-sm font-medium text-gray-700">案件概要・要件メモ</label>
        <textarea name="description" id="description" rows="4"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">{{ old('description', $project->description ?? '') }}</textarea>
        @error('description') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>
</div>
