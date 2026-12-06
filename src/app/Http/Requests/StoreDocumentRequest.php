<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // 帳票番号：全角→半角大文字・前後空白除去
        $docNumber = $this->document_number;
        if ($docNumber !== null && $docNumber !== '') {
            $docNumber = strtoupper(trim(mb_convert_kana($docNumber, 'as')));
        }

        // 明細行の数値サニタイズ＆空行除外
        $rawItems = $this->input('items', []);
        $cleanedItems = [];
        if (is_array($rawItems)) {
            foreach ($rawItems as $item) {
                $itemName = isset($item['item_name']) ? trim($item['item_name']) : '';
                if ($itemName === '') {
                    continue;
                }
                $qty = isset($item['quantity']) ? preg_replace('/[^0-9.]/', '', mb_convert_kana((string)$item['quantity'], 'n')) : '1';
                $price = isset($item['unit_price']) ? preg_replace('/[^0-9\-]/', '', mb_convert_kana((string)$item['unit_price'], 'n')) : '0';

                $cleanedItems[] = [
                    'item_name'  => $itemName,
                    'quantity'   => $qty !== '' ? (float) $qty : 1,
                    'unit'       => isset($item['unit']) ? trim($item['unit']) : null,
                    'unit_price' => $price !== '' ? (int) $price : 0,
                    'tax_rate'   => isset($item['tax_rate']) ? (int) $item['tax_rate'] : 10,
                ];
            }
        }

        $this->merge([
            'document_number' => $docNumber ?: null,
            'title'           => $this->title ? trim($this->title) : null,
            'items'           => $cleanedItems,
        ]);
    }

    public function rules(): array
    {
        $documentId = $this->route('document')?->id;

        return [
            'customer_id'        => ['required', 'exists:customers,id'],
            'project_id'         => ['nullable', 'exists:projects,id'],
            'user_id'            => ['nullable', 'exists:users,id'],
            'type'               => ['required', 'in:estimate,invoice'],
            'document_number'    => [
                'required',
                'string',
                'max:50',
                Rule::unique('documents', 'document_number')->ignore($documentId),
            ],
            'title'              => ['required', 'string', 'max:255'],
            'issue_date'         => ['required', 'date'],
            'due_date'           => ['nullable', 'date', 'after_or_equal:issue_date'],
            'status'             => ['required', 'in:draft,sent,accepted,paid,canceled'],
            'notes'              => ['nullable', 'string', 'max:2000'],
            'items'              => ['required', 'array', 'min:1'],
            'items.*.item_name'  => ['required', 'string', 'max:255'],
            'items.*.quantity'   => ['required', 'numeric', 'min:0.01', 'max:999999'],
            'items.*.unit'       => ['nullable', 'string', 'max:20'],
            'items.*.unit_price' => ['required', 'integer', 'min:-999999999', 'max:999999999'],
            'items.*.tax_rate'   => ['required', 'in:10,8,0'],
        ];
    }

    public function attributes(): array
    {
        return [
            'customer_id'        => '宛先顧客',
            'project_id'         => '関連案件',
            'user_id'            => '発行担当者',
            'type'               => '帳票種別',
            'document_number'    => '帳票番号',
            'title'              => '件名',
            'issue_date'         => '発行日',
            'due_date'           => '有効期限・支払期限',
            'status'             => 'ステータス',
            'notes'              => '備考欄',
            'items'              => '明細行',
            'items.*.item_name'  => '品目名',
            'items.*.quantity'   => '数量',
            'items.*.unit'       => '単位',
            'items.*.unit_price' => '単価',
            'items.*.tax_rate'   => '税率',
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => '明細行を1行以上入力してください。',
            'items.min'      => '明細行を1行以上入力してください。',
        ];
    }
}
