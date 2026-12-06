@php
    $initialItems = old('items', isset($document) ? $document->items->map(fn($i) => [
        'item_name'  => $i->item_name,
        'quantity'   => (float) $i->quantity,
        'unit'       => $i->unit ?? '式',
        'unit_price' => (int) $i->unit_price,
        'tax_rate'   => (int) $i->tax_rate,
    ])->toArray() : [
        ['item_name' => '', 'quantity' => 1, 'unit' => '式', 'unit_price' => 0, 'tax_rate' => 10]
    ]);
@endphp

<div x-data="{
    items: @js($initialItems),
    addItem() {
        this.items.push({ item_name: '', quantity: 1, unit: '式', unit_price: 0, tax_rate: 10 });
    },
    removeItem(index) {
        if (this.items.length > 1) this.items.splice(index, 1);
    },
    lineAmount(item) {
        return Math.floor((parseFloat(item.quantity) || 0) * (parseInt(item.unit_price) || 0));
    },
    get subtotal() {
        return this.items.reduce((sum, item) => sum + this.lineAmount(item), 0);
    },
    get taxAmount() {
        const groups = {};
        this.items.forEach(item => {
            const rate = parseInt(item.tax_rate) || 0;
            groups[rate] = (groups[rate] || 0) + this.lineAmount(item);
        });
        let tax = 0;
        for (const [rate, amount] of Object.entries(groups)) {
            if (parseInt(rate) > 0) tax += Math.floor(amount * (parseInt(rate) / 100));
        }
        return tax;
    },
    get totalAmount() {
        return this.subtotal + this.taxAmount;
    }
}">
    <input type="hidden" name="type" value="{{ old('type', $document->type ?? $type) }}">

    {{-- ヘッダ情報 --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div>
            <label for="document_number" class="block text-sm font-medium text-gray-700">帳票番号 <span class="text-red-500">*</span></label>
            <input type="text" name="document_number" id="document_number"
                   value="{{ old('document_number', $document->document_number ?? $nextNumber) }}" required
                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
            @error('document_number') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="status" class="block text-sm font-medium text-gray-700">ステータス <span class="text-red-500">*</span></label>
            <select name="status" id="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                @foreach ($statuses as $key => $label)
                    <option value="{{ $key }}" @selected(old('status', $document->status ?? 'draft') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="user_id" class="block text-sm font-medium text-gray-700">発行担当者</label>
            <select name="user_id" id="user_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                <option value="">未設定</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}" @selected(old('user_id', $document->user_id ?? auth()->id()) == $user->id)>{{ $user->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="md:col-span-3">
            <label for="title" class="block text-sm font-medium text-gray-700">件名 <span class="text-red-500">*</span></label>
            <input type="text" name="title" id="title" value="{{ old('title', $document->title ?? '') }}" required
                   placeholder="例：Webシステム開発費用"
                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
            @error('title') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="customer_id" class="block text-sm font-medium text-gray-700">宛先顧客 <span class="text-red-500">*</span></label>
            <select name="customer_id" id="customer_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                <option value="">選択してください</option>
                @foreach ($customers as $customer)
                    <option value="{{ $customer->id }}" @selected(old('customer_id', $document->customer_id ?? $selectedCustomerId ?? '') == $customer->id)>
                        {{ $customer->company_name }}
                    </option>
                @endforeach
            </select>
            @error('customer_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="md:col-span-2">
            <label for="project_id" class="block text-sm font-medium text-gray-700">関連案件（任意）</label>
            <select name="project_id" id="project_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                <option value="">指定なし</option>
                @foreach ($projects as $proj)
                    <option value="{{ $proj->id }}" @selected(old('project_id', $document->project_id ?? $selectedProjectId ?? '') == $proj->id)>
                        {{ $proj->title }}（{{ $proj->customer?->company_name }}）
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="issue_date" class="block text-sm font-medium text-gray-700">発行日 <span class="text-red-500">*</span></label>
            <input type="date" name="issue_date" id="issue_date"
                   value="{{ old('issue_date', isset($document) ? $document->issue_date->format('Y-m-d') : now()->format('Y-m-d')) }}" required
                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
        </div>

        <div>
            <label for="due_date" class="block text-sm font-medium text-gray-700">
                {{ ($document->type ?? $type) === 'invoice' ? 'お支払期限' : '見積有効期限' }}
            </label>
            <input type="date" name="due_date" id="due_date"
                   value="{{ old('due_date', isset($document) && $document->due_date ? $document->due_date->format('Y-m-d') : now()->addMonth()->endOfMonth()->format('Y-m-d')) }}"
                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
            @error('due_date') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
    </div>

    {{-- 明細テーブル --}}
    <div class="mb-6">
        <div class="flex justify-between items-center mb-2">
            <h3 class="text-base font-semibold text-gray-800">明細行</h3>
            <button type="button" @click="addItem()" class="px-3 py-1.5 bg-gray-800 text-white text-xs font-semibold rounded hover:bg-gray-700">
                ＋ 明細行を追加
            </button>
        </div>
        @error('items') <p class="mb-2 text-sm text-red-600">{{ $message }}</p> @enderror

        <div class="overflow-x-auto border rounded-lg">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-3 py-2 text-left text-xs font-medium text-gray-500">品目・作業内容</th>
                        <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 w-24">数量</th>
                        <th class="px-3 py-2 text-center text-xs font-medium text-gray-500 w-20">単位</th>
                        <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 w-32">単価（円）</th>
                        <th class="px-3 py-2 text-center text-xs font-medium text-gray-500 w-24">税率</th>
                        <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 w-32">金額（税抜）</th>
                        <th class="px-3 py-2 w-12"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                    <template x-for="(item, index) in items" :key="index">
                        <tr>
                            <td class="p-2">
                                <input type="text" :name="`items[${index}][item_name]`" x-model="item.item_name" required
                                       placeholder="品目名" class="block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                            </td>
                            <td class="p-2">
                                <input type="number" step="0.01" min="0.01" :name="`items[${index}][quantity]`" x-model="item.quantity" required
                                       class="block w-full text-right rounded-md border-gray-300 shadow-sm sm:text-sm">
                            </td>
                            <td class="p-2">
                                <input type="text" :name="`items[${index}][unit]`" x-model="item.unit" placeholder="式"
                                       class="block w-full text-center rounded-md border-gray-300 shadow-sm sm:text-sm">
                            </td>
                            <td class="p-2">
                                <input type="number" :name="`items[${index}][unit_price]`" x-model="item.unit_price" required
                                       class="block w-full text-right rounded-md border-gray-300 shadow-sm sm:text-sm">
                            </td>
                            <td class="p-2">
                                <select :name="`items[${index}][tax_rate]`" x-model="item.tax_rate" class="block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                                    <option value="10">10%</option>
                                    <option value="8">8%</option>
                                    <option value="0">0%</option>
                                </select>
                            </td>
                            <td class="p-2 text-right font-medium text-gray-800 whitespace-nowrap">
                                ¥<span x-text="lineAmount(item).toLocaleString()"></span>
                            </td>
                            <td class="p-2 text-center">
                                <button type="button" @click="removeItem(index)" x-show="items.length > 1" class="text-red-500 hover:text-red-700 text-xs font-bold">✕</button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        {{-- リアルタイム合計表示 --}}
        <div class="mt-4 flex justify-end">
            <dl class="w-64 space-y-1 text-sm bg-gray-50 p-4 rounded-lg border">
                <div class="flex justify-between">
                    <dt class="text-gray-500">税抜小計</dt>
                    <dd class="font-medium">¥<span x-text="subtotal.toLocaleString()"></span></dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-500">消費税額</dt>
                    <dd class="font-medium">¥<span x-text="taxAmount.toLocaleString()"></span></dd>
                </div>
                <div class="flex justify-between border-t pt-2 text-base font-bold">
                    <dt class="text-gray-900">税込合計</dt>
                    <dd class="text-indigo-600">¥<span x-text="totalAmount.toLocaleString()"></span></dd>
                </div>
            </dl>
        </div>
    </div>

    {{-- 備考欄 --}}
    <div>
        <label for="notes" class="block text-sm font-medium text-gray-700">備考欄（帳票に印字されます）</label>
        <textarea name="notes" id="notes" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">{{ old('notes', $document->notes ?? '') }}</textarea>
    </div>
</div>

