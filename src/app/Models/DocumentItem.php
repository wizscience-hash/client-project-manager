<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'document_id',
        'sort_order',
        'item_name',
        'quantity',
        'unit',
        'unit_price',
        'tax_rate',
        'amount',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
