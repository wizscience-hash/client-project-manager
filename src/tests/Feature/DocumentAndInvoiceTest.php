<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\Customer;
use App\Models\Document;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentAndInvoiceTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Customer $customer;
    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['role' => 'admin']);
        $this->customer = Customer::create([
            'company_name' => '株式会社帳票テスト',
            'honorific'    => '御中',
        ]);
        $this->project = Project::create([
            'customer_id' => $this->customer->id,
            'user_id'     => $this->user->id,
            'title'       => '業務アプリ開発',
            'status'      => 'in_progress',
        ]);
    }

    public function test_estimate_creation_calculates_mixed_tax_rates_accurately(): void
    {
        // 10%対象: 100,000円（税 10,000円） + 8%対象: 1,005円（税 floor(80.4) = 80円） + 0%対象: 5,000円（税 0円）
        // 税抜小計: 106,005円 / 消費税合計: 10,080円 / 税込合計: 116,085円
        $response = $this->actingAs($this->user)->post(route('documents.store'), [
            'customer_id'     => $this->customer->id,
            'project_id'      => $this->project->id,
            'user_id'         => $this->user->id,
            'type'            => 'estimate',
            'document_number' => 'EST-202612-001',
            'title'           => 'システム開発お見積書',
            'issue_date'      => '2026-12-08',
            'due_date'        => '2026-12-31',
            'status'          => 'sent',
            'notes'           => 'インボイス制度対応テスト',
            'items'           => [
                [
                    'item_name'  => '設計・開発費',
                    'quantity'   => 1,
                    'unit'       => '式',
                    'unit_price' => 100000,
                    'tax_rate'   => 10,
                ],
                [
                    'item_name'  => '軽減税率対象品目',
                    'quantity'   => 1,
                    'unit'       => '式',
                    'unit_price' => 1005,
                    'tax_rate'   => 8,
                ],
                [
                    'item_name'  => '非課税立替金',
                    'quantity'   => 1,
                    'unit'       => '式',
                    'unit_price' => 5000,
                    'tax_rate'   => 0,
                ],
            ],
        ]);

        $estimate = Document::where('document_number', 'EST-202612-001')->firstOrFail();
        $response->assertRedirect(route('documents.show', $estimate));

        $this->assertEquals(106005, $estimate->subtotal);
        $this->assertEquals(10080, $estimate->tax_amount);
        $this->assertEquals(116085, $estimate->total_amount);
        $this->assertCount(3, $estimate->items);
    }

    public function test_estimate_can_be_duplicated_to_invoice_with_source_link(): void
    {
        $estimate = Document::create([
            'customer_id'     => $this->customer->id,
            'project_id'      => $this->project->id,
            'user_id'         => $this->user->id,
            'type'            => 'estimate',
            'document_number' => 'EST-202612-010',
            'title'           => 'Webサイト構築見積',
            'issue_date'      => '2026-12-01',
            'status'          => 'accepted',
            'subtotal'        => 200000,
            'tax_amount'      => 20000,
            'total_amount'    => 220000,
        ]);

        $estimate->items()->create([
            'sort_order' => 1,
            'item_name'  => 'コーディング一式',
            'quantity'   => 1,
            'unit'       => '式',
            'unit_price' => 200000,
            'tax_rate'   => 10,
            'amount'     => 200000,
        ]);

        // ワンクリック複製変換を実行
        $response = $this->actingAs($this->user)
            ->post(route('documents.duplicate-to-invoice', $estimate));

        $invoice = Document::where('type', 'invoice')
            ->where('source_document_id', $estimate->id)
            ->firstOrFail();

        $response->assertRedirect(route('documents.edit', $invoice));
        $this->assertEquals('draft', $invoice->status);
        $this->assertEquals(220000, $invoice->total_amount);
        $this->assertCount(1, $invoice->items);
        $this->assertEquals('コーディング一式', $invoice->items->first()->item_name);
    }

    public function test_document_pdf_endpoint_returns_pdf_stream(): void
    {
        CompanyProfile::create([
            'company_name'   => 'テスト自社株式会社',
            'invoice_number' => 'T1234567890123',
        ]);

        $document = Document::create([
            'customer_id'     => $this->customer->id,
            'type'            => 'invoice',
            'document_number' => 'INV-202612-001',
            'title'           => 'PDF出力テスト請求書',
            'issue_date'      => '2026-12-08',
            'status'          => 'sent',
            'subtotal'        => 50000,
            'tax_amount'      => 5000,
            'total_amount'    => 55000,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('documents.pdf', $document));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }
}
