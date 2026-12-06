<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDocumentRequest;
use App\Http\Requests\UpdateDocumentRequest;
use App\Models\Customer;
use App\Models\Document;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;

class DocumentController extends Controller
{
    public const STATUS_LABELS = [
        'draft'    => '下書き',
        'sent'     => '送付済',
        'accepted' => '受注',
        'paid'     => '入金済',
        'canceled' => '取消',
    ];

    public function index(Request $request): View
    {
        $query = Document::with(['customer', 'project', 'user']);

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('keyword')) {
            $keyword = $request->keyword;
            $query->where(function ($q) use ($keyword) {
                $q->where('document_number', 'like', "%{$keyword}%")
                  ->orWhere('title', 'like', "%{$keyword}%")
                  ->orWhereHas('customer', function ($cq) use ($keyword) {
                      $cq->where('company_name', 'like', "%{$keyword}%");
                  });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $documents = $query->orderByDesc('issue_date')->orderByDesc('id')->paginate(15)->withQueryString();
        $statuses = self::STATUS_LABELS;

        return view('documents.index', compact('documents', 'statuses'));
    }

    public function create(Request $request): View
    {
        $type = $request->query('type', 'estimate') === 'invoice' ? 'invoice' : 'estimate';
        $customers = Customer::orderBy('company_name')->get();
        $projects = Project::with('customer')->orderByDesc('id')->get();
        $users = User::orderBy('id')->get();
        $statuses = self::STATUS_LABELS;
        $nextNumber = $this->generateNextDocumentNumber($type);

        $selectedProjectId = $request->query('project_id');
        $selectedCustomerId = $request->query('customer_id');
        if ($selectedProjectId && !$selectedCustomerId) {
            $project = Project::find($selectedProjectId);
            $selectedCustomerId = $project?->customer_id;
        }

        return view('documents.create', compact(
            'type', 'customers', 'projects', 'users', 'statuses',
            'nextNumber', 'selectedCustomerId', 'selectedProjectId'
        ));
    }

    public function store(StoreDocumentRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $totals = $this->calculateTotals($validated['items']);

        $document = DB::transaction(function () use ($validated, $totals) {
            $doc = Document::create([
                'customer_id'     => $validated['customer_id'],
                'project_id'      => $validated['project_id'] ?? null,
                'user_id'         => $validated['user_id'] ?? null,
                'type'            => $validated['type'],
                'document_number' => $validated['document_number'],
                'title'           => $validated['title'],
                'issue_date'      => $validated['issue_date'],
                'due_date'        => $validated['due_date'] ?? null,
                'status'          => $validated['status'],
                'subtotal'        => $totals['subtotal'],
                'tax_amount'      => $totals['tax_amount'],
                'total_amount'    => $totals['total_amount'],
                'notes'           => $validated['notes'] ?? null,
            ]);

            foreach ($totals['items'] as $index => $item) {
                $doc->items()->create([
                    'sort_order' => $index + 1,
                    'item_name'  => $item['item_name'],
                    'quantity'   => $item['quantity'],
                    'unit'       => $item['unit'],
                    'unit_price' => $item['unit_price'],
                    'tax_rate'   => $item['tax_rate'],
                    'amount'     => $item['amount'],
                ]);
            }

            return $doc;
        });

        return redirect()
            ->route('documents.show', $document)
            ->with('status', ($document->isEstimate() ? '見積書' : '請求書') . 'を作成しました。');
    }

    public function show(Document $document): View
    {
        $document->load(['customer', 'project', 'user', 'items', 'sourceDocument', 'derivedDocuments']);
        $statuses = self::STATUS_LABELS;

        return view('documents.show', compact('document', 'statuses'));
    }

    public function edit(Document $document): View
    {
        $document->load('items');
        $customers = Customer::orderBy('company_name')->get();
        $projects = Project::with('customer')->orderByDesc('id')->get();
        $users = User::orderBy('id')->get();
        $statuses = self::STATUS_LABELS;

        return view('documents.edit', compact('document', 'customers', 'projects', 'users', 'statuses'));
    }

        public function update(UpdateDocumentRequest $request, Document $document): RedirectResponse
    {
        $validated = $request->validated();
        $totals = $this->calculateTotals($validated['items']);

        DB::transaction(function () use ($document, $validated, $totals) {
            $document->update([
                'customer_id'     => $validated['customer_id'],
                'project_id'      => $validated['project_id'] ?? null,
                'user_id'         => $validated['user_id'] ?? null,
                'type'            => $validated['type'],
                'document_number' => $validated['document_number'],
                'title'           => $validated['title'],
                'issue_date'      => $validated['issue_date'],
                'due_date'        => $validated['due_date'] ?? null,
                'status'          => $validated['status'],
                'subtotal'        => $totals['subtotal'],
                'tax_amount'      => $totals['tax_amount'],
                'total_amount'    => $totals['total_amount'],
                'notes'           => $validated['notes'] ?? null,
            ]);

            $document->items()->delete();
            foreach ($totals['items'] as $index => $item) {
                $document->items()->create([
                    'sort_order' => $index + 1,
                    'item_name'  => $item['item_name'],
                    'quantity'   => $item['quantity'],
                    'unit'       => $item['unit'],
                    'unit_price' => $item['unit_price'],
                    'tax_rate'   => $item['tax_rate'],
                    'amount'     => $item['amount'],
                ]);
            }
        });

        return redirect()
            ->route('documents.show', $document)
            ->with('status', ($document->isEstimate() ? '見積書' : '請求書') . 'を更新しました。');
    }

    public function destroy(Document $document): RedirectResponse
    {
        $document->delete();

        return redirect()
            ->route('documents.index')
            ->with('status', '帳票「' . $document->document_number . '」を削除しました（ゴミ箱から復元可能です）。');
    }

    public function duplicateToInvoice(Document $document): RedirectResponse
    {
        $document->load('items');

        $invoice = DB::transaction(function () use ($document) {
            $newDoc = Document::create([
                'customer_id'        => $document->customer_id,
                'project_id'         => $document->project_id,
                'user_id'            => Auth::id() ?? $document->user_id,
                'source_document_id' => $document->id,
                'type'               => 'invoice',
                'document_number'    => $this->generateNextDocumentNumber('invoice'),
                'title'              => $document->title,
                'issue_date'         => now()->toDateString(),
                'due_date'           => now()->addMonth()->endOfMonth()->toDateString(),
                'status'             => 'draft',
                'subtotal'           => $document->subtotal,
                'tax_amount'         => $document->tax_amount,
                'total_amount'       => $document->total_amount,
                'notes'              => $document->notes,
            ]);


            foreach ($document->items as $item) {
                $newDoc->items()->create([
                    'sort_order' => $item->sort_order,
                    'item_name'  => $item->item_name,
                    'quantity'   => $item->quantity,
                    'unit'       => $item->unit,
                    'unit_price' => $item->unit_price,
                    'tax_rate'   => $item->tax_rate,
                    'amount'     => $item->amount,
                ]);
            }

            return $newDoc;
        });

        return redirect()
            ->route('documents.edit', $invoice)
            ->with('status', '見積書（' . $document->document_number . '）から請求書の下書きを作成しました。');
    }

    private function calculateTotals(array $items): array
    {
        $subtotal = 0;
        $taxGroupSubtotals = [];
        $calculatedItems = [];

        foreach ($items as $item) {
            $lineAmount = (int) floor($item['quantity'] * $item['unit_price']);
            $taxRate = (int) $item['tax_rate'];

            $subtotal += $lineAmount;
            $taxGroupSubtotals[$taxRate] = ($taxGroupSubtotals[$taxRate] ?? 0) + $lineAmount;

            $item['amount'] = $lineAmount;
            array_push($calculatedItems, $item);
        }

        $taxAmount = 0;
        foreach ($taxGroupSubtotals as $rate => $groupSubtotal) {
            if ($rate > 0) {
                $taxAmount += (int) floor($groupSubtotal * ($rate / 100));
            }
        }

        return [
            'subtotal'     => $subtotal,
            'tax_amount'   => $taxAmount,
            'total_amount' => $subtotal + $taxAmount,
            'items'        => $calculatedItems,
        ];
    }

    private function generateNextDocumentNumber(string $type): string
    {
        $prefix = ($type === 'invoice' ? 'INV' : 'EST') . '-' . now()->format('Ym') . '-';

        $latest = Document::withTrashed()
            ->where('document_number', 'like', $prefix . '%')
            ->orderByDesc('document_number')
            ->first();

        $nextSeq = 1;
        if ($latest && preg_match('/(\d+)$/', $latest->document_number, $matches)) {
            $nextSeq = ((int) $matches[1]) + 1;
        }

        return $prefix . str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);
    }
}
