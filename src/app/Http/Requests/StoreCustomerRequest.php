<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * バリデーション前の入力値正規化（サニタイズ）
     */
    protected function prepareForValidation(): void
    {
        $postalCode = $this->postal_code;
        if ($postalCode !== null && $postalCode !== '') {
            // 全角数字を半角にし、数字以外（ハイフン・空白等）を除去
            $postalCode = mb_convert_kana($postalCode, 'n');
            $postalCode = preg_replace('/[^0-9]/', '', $postalCode);
        }

        $phone = $this->phone;
        if ($phone !== null && $phone !== '') {
            // 全角英数字を半角にし、長音・全角ハイフンを半角ハイフンに統一
            $phone = mb_convert_kana($phone, 'as');
            $phone = str_replace(['ー', '－', '―', '‐'], '-', trim($phone));
        }

        $email = $this->email;
        if ($email !== null && $email !== '') {
            $email = strtolower(trim(mb_convert_kana($email, 'as')));
        }

        $this->merge([
            'company_name' => $this->company_name ? trim($this->company_name) : null,
            'department'   => $this->department ? trim($this->department) : null,
            'contact_name' => $this->contact_name ? trim($this->contact_name) : null,
            'postal_code'  => $postalCode ?: null,
            'address1'     => $this->address1 ? trim($this->address1) : null,
            'address2'     => $this->address2 ? trim($this->address2) : null,
            'phone'        => $phone ?: null,
            'email'        => $email ?: null,
        ]);
    }

    /**
     * 検証ルールを返す。
     *
     * メールは書式だけを検証する。DNSまで調べると、環境や通信状態によって結果が変わるため。
     *
     * @return array<string, array<int, string>> 項目ごとの検証ルール
     */
    public function rules(): array
    {
        return [
            'user_id'      => ['nullable', 'exists:users,id'],
            'company_name' => ['required', 'string', 'max:255'],
            'department'   => ['nullable', 'string', 'max:100'],
            'contact_name' => ['nullable', 'string', 'max:100'],
            'honorific'    => ['required', 'in:御中,様'],
            'postal_code'  => ['nullable', 'digits:7'],
            'address1'     => ['nullable', 'string', 'max:255'],
            'address2'     => ['nullable', 'string', 'max:255'],
            'phone'        => ['nullable', 'string', 'max:20', 'regex:/^[0-9\-]+$/'],
            'email'        => ['nullable', 'string', 'max:255', 'email:rfc'],
            'notes'        => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'user_id'      => '主担当者',
            'company_name' => '会社名',
            'department'   => '部署名',
            'contact_name' => '先方担当者名',
            'honorific'    => '敬称',
            'postal_code'  => '郵便番号',
            'address1'     => '住所1（都道府県・番地）',
            'address2'     => '住所2（建物名・部屋番号）',
            'phone'        => '電話番号',
            'email'        => 'メールアドレス',
            'notes'        => '社内共有メモ',
        ];
    }
}

