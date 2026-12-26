<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * 自社情報の更新リクエストを認可・検証するフォームリクエスト。
 */
class UpdateCompanyProfileRequest extends FormRequest
{
    /**
     * 自社情報を更新できるのは管理者だけに制限する。
     *
     * @return bool 管理者の場合は true（それ以外は 403 になる）
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        // 郵便番号：全角→半角、数字以外（ハイフン等）を除去
        $postalCode = $this->postal_code;
        if ($postalCode !== null && $postalCode !== '') {
            $postalCode = preg_replace('/[^0-9]/', '', mb_convert_kana($postalCode, 'n'));
        }

        // 電話番号：全角→半角、長音記号を半角ハイフンへ統一
        $phone = $this->phone;
        if ($phone !== null && $phone !== '') {
            $phone = str_replace(['ー', '－', '―', '‐'], '-', trim(mb_convert_kana($phone, 'as')));
        }

        // メール：前後空白除去・全角→半角・小文字化
        $email = $this->email;
        if ($email !== null && $email !== '') {
            $email = strtolower(trim(mb_convert_kana($email, 'as')));
        }

        // インボイス登録番号：全角→半角・大文字化・前後空白除去
        $invoiceNumber = $this->invoice_number;
        if ($invoiceNumber !== null && $invoiceNumber !== '') {
            $invoiceNumber = strtoupper(trim(mb_convert_kana($invoiceNumber, 'as')));
        }

        $this->merge([
            'company_name'   => $this->company_name ? trim($this->company_name) : null,
            'postal_code'    => $postalCode ?: null,
            'address1'       => $this->address1 ? trim($this->address1) : null,
            'address2'       => $this->address2 ? trim($this->address2) : null,
            'phone'          => $phone ?: null,
            'email'          => $email ?: null,
            'invoice_number' => $invoiceNumber ?: null,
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
            'company_name'   => ['required', 'string', 'max:255'],
            'postal_code'    => ['nullable', 'digits:7'],
            'address1'       => ['nullable', 'string', 'max:255'],
            'address2'       => ['nullable', 'string', 'max:255'],
            'phone'          => ['nullable', 'string', 'max:20', 'regex:/^[0-9\-]+$/'],
            'email'          => ['nullable', 'string', 'max:255', 'email:rfc'],
            'invoice_number' => ['nullable', 'regex:/^T[0-9]{13}$/'],
            'bank_info'      => ['nullable', 'string', 'max:1000'],
            'logo'           => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            'remove_logo'    => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'company_name'   => '自社名・屋号',
            'postal_code'    => '郵便番号',
            'address1'       => '所在地1（都道府県・番地）',
            'address2'       => '所在地2（建物名・部屋番号）',
            'phone'          => '代表電話番号',
            'email'          => '代表メールアドレス',
            'invoice_number' => 'インボイス登録番号',
            'bank_info'      => '振込先口座情報',
            'logo'           => '社判・ロゴ画像',
        ];
    }

    public function messages(): array
    {
        return [
            'invoice_number.regex' => 'インボイス登録番号は「T」から始まる13桁の数字（計14文字）で入力してください。',
        ];
    }
}
