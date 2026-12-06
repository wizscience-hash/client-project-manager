<?php

namespace App\Http\Requests;

class UpdateDocumentRequest extends StoreDocumentRequest
{
    // StoreDocumentRequest のルールを継承（$this->route('document') で自身の帳票番号重複を除外済）
}
