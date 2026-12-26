<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * 認証および担当者管理に利用するユーザー情報を表すモデル。
 */
class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * 保護対象となる初期デモアカウントのメールアドレス一覧。
     *
     * 2026-12-26以前の初期データを使う環境でも保護が外れないよう、旧アドレスも含める。
     *
     * @var array<int, string>
     */
    public const DEMO_ACCOUNT_EMAILS = [
        'demo-admin@systemhousewise.jp',
        'demo-member@systemhousewise.jp',
        'admin@example.com',
        'member@example.com',
    ];

    /**
     * デモアカウントの認証情報変更・削除を拒否するときの案内文。
     */
    public const DEMO_ACCOUNT_PROTECTION_MESSAGE = 'デモ環境のため、初期アカウントの認証情報変更および削除はできません。';

    protected $fillable = [
        'name',
        'email',
        'department',
        'role',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * 指定されたメールアドレスが初期デモアカウントか判定する。
     *
     * @param  string  $email  判定するメールアドレス
     * @return bool 初期デモアカウントの場合は true
     */
    public static function isDemoAccountEmail(string $email): bool
    {
        return in_array(strtolower($email), self::DEMO_ACCOUNT_EMAILS, true);
    }

    /**
     * このユーザーが初期デモアカウントか判定する。
     *
     * @return bool 初期デモアカウントの場合は true
     */
    public function isDemoAccount(): bool
    {
        return self::isDemoAccountEmail($this->email);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }
}
