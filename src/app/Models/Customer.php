<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'company_name',
        'department',
        'contact_name',
        'honorific',
        'postal_code',
        'address1',
        'address2',
        'phone',
        'email',
        'notes',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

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
