<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class CompanyProfile extends Model
{
    protected $fillable = [
        'company_name',
        'postal_code',
        'address1',
        'address2',
        'phone',
        'email',
        'invoice_number',
        'bank_info',
        'logo_path',
    ];

    // 郵便番号を XXX-XXXX 形式で取得するアクセサ
    protected function formattedPostalCode(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (!$this->postal_code || strlen($this->postal_code) !== 7) {
                    return $this->postal_code;
                }
                return substr($this->postal_code, 0, 3) . '-' . substr($this->postal_code, 3);
            }
        );
    }
}
