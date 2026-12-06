<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $budget = $this->budget;
        if ($budget !== null && $budget !== '') {
            $budget = preg_replace('/[^0-9]/', '', mb_convert_kana($budget, 'n'));
        }

        $this->merge([
            'title'  => $this->title ? trim($this->title) : null,
            'budget' => $budget !== '' && $budget !== null ? (int) $budget : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'exists:customers,id'],
            'user_id'     => ['nullable', 'exists:users,id'],
            'title'       => ['required', 'string', 'max:255'],
            'status'      => ['required', 'in:negotiating,in_progress,completed,lost'],
            'start_date'  => ['nullable', 'date'],
            'due_date'    => ['nullable', 'date', 'after_or_equal:start_date'],
            'budget'      => ['nullable', 'integer', 'min:0', 'max:2000000000'],
            'description' => ['nullable', 'string', 'max:3000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'customer_id' => '取引先顧客',
            'user_id'     => '案件担当者',
            'title'       => '案件名',
            'status'      => '進捗ステータス',
            'start_date'  => '開始予定日',
            'due_date'    => '納期・完了予定日',
            'budget'      => '予定予算',
            'description' => '案件概要・要件メモ',
        ];
    }
}
