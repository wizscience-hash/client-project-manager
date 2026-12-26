<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * 初期デモアカウントの認証情報変更と削除制限を検証するFeature Test。
 */
class DemoAccountProtectionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 保護対象の初期デモアカウントを返す。
     *
     * @return array<string, array{string}> テスト対象メールアドレスのデータセット
     */
    public static function demoAccountEmails(): array
    {
        return [
            'admin' => ['demo-admin@systemhousewise.jp'],
            'member' => ['demo-member@systemhousewise.jp'],
            '旧admin' => ['admin@example.com'],
            '旧member' => ['member@example.com'],
        ];
    }

    /**
     * デモアカウントのメールアドレス変更が拒否されることを確認する。
     *
     * @param  string  $email  保護対象のメールアドレス
     */
    #[DataProvider('demoAccountEmails')]
    public function test_demo_account_email_cannot_be_changed(string $email): void
    {
        $user = User::factory()->create(['email' => $email]);

        $this->actingAs($user)
            ->from('/profile')
            ->patch('/profile', [
                'name' => $user->name,
                'email' => 'changed@example.com',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasErrors([
                'demo_account' => User::DEMO_ACCOUNT_PROTECTION_MESSAGE,
            ]);

        $this->assertSame($email, $user->fresh()->email);
    }

    /**
     * デモアカウントのメールアドレスを変えないプロフィール更新は許可されることを確認する。
     *
     * @param  string  $email  保護対象のメールアドレス
     */
    #[DataProvider('demoAccountEmails')]
    public function test_demo_account_can_update_noncredential_profile_information(string $email): void
    {
        $user = User::factory()->create(['email' => $email]);

        $this->actingAs($user)
            ->patch('/profile', [
                'name' => '更新後のデモユーザー',
                'email' => $email,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertSame('更新後のデモユーザー', $user->fresh()->name);
        $this->assertSame($email, $user->fresh()->email);
    }

    /**
     * デモアカウントのログイン中パスワード変更が拒否されることを確認する。
     *
     * @param  string  $email  保護対象のメールアドレス
     */
    #[DataProvider('demoAccountEmails')]
    public function test_demo_account_password_cannot_be_changed(string $email): void
    {
        $user = User::factory()->create(['email' => $email]);

        $this->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasErrors([
                'demo_account' => User::DEMO_ACCOUNT_PROTECTION_MESSAGE,
            ]);

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    /**
     * デモアカウントのパスワード再設定が拒否されることを確認する。
     *
     * @param  string  $email  保護対象のメールアドレス
     */
    #[DataProvider('demoAccountEmails')]
    public function test_demo_account_password_reset_is_rejected(string $email): void
    {
        $user = User::factory()->create(['email' => $email]);
        $token = Password::createToken($user);

        $this->from('/reset-password/'.$token)
            ->post('/reset-password', [
                'token' => $token,
                'email' => $email,
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertRedirect('/reset-password/'.$token)
            ->assertSessionHasErrors([
                'email' => User::DEMO_ACCOUNT_PROTECTION_MESSAGE,
            ]);

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    /**
     * デモアカウント自身によるプロフィールからの削除が拒否されることを確認する。
     *
     * @param  string  $email  保護対象のメールアドレス
     */
    #[DataProvider('demoAccountEmails')]
    public function test_demo_account_cannot_delete_itself(string $email): void
    {
        $user = User::factory()->create(['email' => $email]);

        $this->actingAs($user)
            ->delete('/profile', ['password' => 'password'])
            ->assertRedirect('/profile')
            ->assertSessionHasErrors([
                'demo_account' => User::DEMO_ACCOUNT_PROTECTION_MESSAGE,
            ]);

        $this->assertNotSoftDeleted('users', ['id' => $user->id]);
    }

    /**
     * 管理者によるデモアカウントの担当者管理画面からの削除が拒否されることを確認する。
     *
     * @param  string  $email  保護対象のメールアドレス
     */
    #[DataProvider('demoAccountEmails')]
    public function test_demo_account_cannot_be_deleted_from_user_management(string $email): void
    {
        $admin = User::factory()->create([
            'email' => 'operator@example.com',
            'role' => 'admin',
        ]);
        $user = User::factory()->create(['email' => $email]);

        $this->actingAs($admin)
            ->delete(route('users.destroy', $user))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('error', User::DEMO_ACCOUNT_PROTECTION_MESSAGE);

        $this->assertNotSoftDeleted('users', ['id' => $user->id]);
    }

    /**
     * デモアカウントのプロフィール画面に保護案内が表示されることを確認する。
     */
    public function test_demo_account_profile_displays_protection_notice(): void
    {
        $user = User::factory()->create(['email' => 'demo-admin@systemhousewise.jp']);

        $this->actingAs($user)
            ->get('/profile')
            ->assertOk()
            ->assertSee(User::DEMO_ACCOUNT_PROTECTION_MESSAGE);
    }

    /**
     * 担当者管理画面に初期デモアカウントの保護案内が表示されることを確認する。
     */
    public function test_user_management_displays_protection_notice(): void
    {
        $admin = User::factory()->create([
            'email' => 'operator@example.com',
            'role' => 'admin',
        ]);
        User::factory()->create([
            'email' => 'demo-admin@systemhousewise.jp',
            'role' => 'admin',
        ]);
        User::factory()->create(['email' => 'demo-member@systemhousewise.jp']);

        $this->actingAs($admin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee('demo-admin@systemhousewise.jp')
            ->assertSee('demo-member@systemhousewise.jp')
            ->assertSee('認証情報の変更および削除ができません。');
    }
}
