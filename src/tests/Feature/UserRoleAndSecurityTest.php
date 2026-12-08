<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserRoleAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_user_cannot_access_user_management(): void
    {
        $member = User::factory()->create(['role' => 'member']);

        $this->actingAs($member)
            ->get(route('users.index'))
            ->assertForbidden();

        $this->actingAs($member)
            ->post(route('users.store'), [
                'name'                  => '不正追加ユーザー',
                'email'                 => 'unauth@example.com',
                'role'                  => 'admin',
                'password'              => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertForbidden();
    }

    public function test_admin_can_create_and_soft_delete_staff_but_cannot_delete_self(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // 1. 管理者による新規担当者追加
        $this->actingAs($admin)->post(route('users.store'), [
            'name'                  => '新規 営業担当',
            'email'                 => 'sales@example.com',
            'department'            => '営業第一部',
            'role'                  => 'member',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('users.index'));

        $newStaff = User::where('email', 'sales@example.com')->firstOrFail();
        $this->assertEquals('member', $newStaff->role);

        // 2. 自分自身の削除はブロックされる
        $this->actingAs($admin)
            ->delete(route('users.destroy', $admin))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted('users', ['id' => $admin->id]);

        // 3. 他担当者の無効化（論理削除）は成功する
        $this->actingAs($admin)
            ->delete(route('users.destroy', $newStaff))
            ->assertRedirect(route('users.index'));

        $this->assertSoftDeleted('users', ['id' => $newStaff->id]);
    }
}
