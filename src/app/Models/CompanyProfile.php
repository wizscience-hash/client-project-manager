<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;

/**
 * 帳票に印字する自社情報（1レコード運用）のモデル。
 */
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

    /**
     * ロゴ画像を、PDFへ直接埋め込めるデータURIで取得するアクセサ。
     *
     * PDFライブラリはアプリ本体の外にあるファイルを読まないため、パスではなく中身を渡す。
     *
     * @return Attribute<string|null, never> データURI（未登録、ファイルなし、PNG・JPEG以外の場合は null）
     */
    protected function logoDataUri(): Attribute
    {
        return Attribute::make(
            get: function (): ?string {
                if (! $this->logo_path) {
                    return null;
                }

                $path = public_path($this->logo_path);
                if (! File::isFile($path)) {
                    return null;
                }

                $mimeType = File::mimeType($path);
                if (! in_array($mimeType, ['image/png', 'image/jpeg'], true)) {
                    return null;
                }

                return "data:{$mimeType};base64,".base64_encode(File::get($path));
            }
        );
    }
}
