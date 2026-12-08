<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerAndProjectManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['role' => 'member']);
    }

    public function test_guest_cannot_access_protected_routes(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('customers.index'))->assertRedirect(route('login'));
        $this->get(route('projects.index'))->assertRedirect(route('login'));
        $this->get(route('documents.index'))->assertRedirect(route('login'));
        $this->get(route('trash.index'))->assertRedirect(route('login'));
    }

    public function test_customer_crud_and_soft_delete_restore_flow(): void
    {
        // 1. 新規登録
        $response = $this->actingAs($this->user)->post(route('customers.store'), [
            'user_id'      => $this->user->id,
            'company_name' => '株式会社テスト商事',
            'department'   => '開発部',
            'contact_name' => '山田 太郎',
            'honorific'    => '様',
            'postal_code'  => '8300001',
            'address1'     => '福岡県久留米市中央町1-1',
            'address2'     => 'テストビル3F',
            'phone'        => '0942-00-1111',
            'email'        => 'yamada@gmail.com',
            'notes'        => 'テスト備考',
        ]);

        $customer = Customer::where('company_name', '株式会社テスト商事')->firstOrFail();
        $response->assertRedirect(route('customers.show', $customer));
        $this->assertDatabaseHas('customers', [
            'id'           => $customer->id,
            'company_name' => '株式会社テスト商事',
            'postal_code'  => '8300001',
        ]);

        // 2. 検索・一覧表示
        $this->actingAs($this->user)
            ->get(route('customers.index', ['keyword' => 'テスト商事']))
            ->assertOk()
            ->assertSee('株式会社テスト商事');

        // 3. 更新
        $this->actingAs($this->user)->put(route('customers.update', $customer), [
            'user_id'      => $this->user->id,
            'company_name' => '株式会社テスト商事（改）',
            'honorific'    => '御中',
        ])->assertRedirect(route('customers.show', $customer));

        $this->assertDatabaseHas('customers', [
            'id'           => $customer->id,
            'company_name' => '株式会社テスト商事（改）',
        ]);

        // 4. 論理削除（SoftDeletes）
        $this->actingAs($this->user)
            ->delete(route('customers.destroy', $customer))
            ->assertRedirect(route('customers.index'));

        $this->assertSoftDeleted('customers', ['id' => $customer->id]);

        // 5. ゴミ箱画面での表示とワンクリック復元
        $this->actingAs($this->user)
            ->get(route('trash.index'))
            ->assertOk()
            ->assertSee('株式会社テスト商事（改）');

        $this->actingAs($this->user)
            ->patch(route('trash.restore', ['type' => 'customer', 'id' => $customer->id]))
            ->assertRedirect(route('trash.index'));

        $this->assertNotSoftDeleted('customers', ['id' => $customer->id]);
    }

    public function test_customer_validation_errors(): void
    {
        $response = $this->actingAs($this->user)->post(route('customers.store'), [
            'company_name' => '',           // 必須エラー
            'honorific'    => '殿',         // 不正な敬称
            'postal_code'  => '123',        // 7桁以外
            'email'        => 'not-email',  // メール形式不正
        ]);

        $response->assertSessionHasErrors(['company_name', 'honorific', 'postal_code', 'email']);
    }

    public function test_project_crud_and_soft_delete_restore_flow(): void
    {
        $customer = Customer::create([
            'company_name' => '株式会社案件クライアント',
            'honorific'    => '御中',
        ]);

        // 1. 登録
        $response = $this->actingAs($this->user)->post(route('projects.store'), [
            'customer_id' => $customer->id,
            'user_id'     => $this->user->id,
            'title'       => '基幹システム刷新プロジェクト',
            'status'      => 'in_progress',
            'start_date'  => '2026-12-01',
            'due_date'    => '2027-03-31',
            'budget'      => 2500000,
            'description' => 'LaravelによるWeb化',
        ]);

        $project = Project::where('title', '基幹システム刷新プロジェクト')->firstOrFail();
        $response->assertRedirect(route('projects.show', $project));

        // 2. 更新
        $this->actingAs($this->user)->put(route('projects.update', $project), [
            'customer_id' => $customer->id,
            'user_id'     => $this->user->id,
            'title'       => '基幹システム刷新プロジェクト（フェーズ2）',
            'status'      => 'completed',
            'start_date'  => '2026-12-01',
            'due_date'    => '2027-04-30',
            'budget'      => 3000000,
        ])->assertRedirect(route('projects.show', $project));

        $this->assertDatabaseHas('projects', [
            'id'     => $project->id,
            'status' => 'completed',
            'budget' => 3000000,
        ]);

        // 3. 論理削除とゴミ箱復元
        $this->actingAs($this->user)->delete(route('projects.destroy', $project));
        $this->assertSoftDeleted('projects', ['id' => $project->id]);

        $this->actingAs($this->user)
            ->patch(route('trash.restore', ['type' => 'project', 'id' => $project->id]))
            ->assertRedirect(route('trash.index'));

        $this->assertNotSoftDeleted('projects', ['id' => $project->id]);
    }
}
