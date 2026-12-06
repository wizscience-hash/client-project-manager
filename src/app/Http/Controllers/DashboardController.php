<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Document;
use App\Models\Project;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $startOfMonth = now()->startOfMonth()->toDateString();
        $endOfMonth   = now()->endOfMonth()->toDateString();

        // 今月の請求合計金額（取消以外）
        $monthlyInvoiceTotal = Document::where('type', 'invoice')
            ->where('status', '!=', 'canceled')
            ->whereBetween('issue_date', [$startOfMonth, $endOfMonth])
            ->sum('total_amount');

        // 未入金（送付済）の請求書件数と合計金額
        $unpaidInvoices = Document::with('customer')
            ->where('type', 'invoice')
            ->where('status', 'sent')
            ->orderBy('due_date')
            ->get();

        // 進行中の案件数・顧客数
        $inProgressProjectCount = Project::where('status', 'in_progress')->count();
        $customerCount = Customer::count();

        // 最近作成・更新された帳票5件
        $recentDocuments = Document::with(['customer', 'user'])
            ->latest('updated_at')
            ->take(5)
            ->get();

        $statuses = DocumentController::STATUS_LABELS;

        return view('dashboard', compact(
            'monthlyInvoiceTotal',
            'unpaidInvoices',
            'inProgressProjectCount',
            'customerCount',
            'recentDocuments',
            'statuses'
        ));
    }
}
