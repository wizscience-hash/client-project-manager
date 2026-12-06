<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Document;
use App\Models\Project;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CsvExportController extends Controller
{
    public function customers(): StreamedResponse
    {
        $filename = 'customers_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'ID', '会社名', '先方部署', '先方担当者', '敬称',
                '郵便番号', '住所1', '住所2', '電話番号', 'メールアドレス', '自社主担当', '登録日時'
            ]);

            Customer::with('user')->orderBy('id')->chunk(200, function ($customers) use ($handle) {
                foreach ($customers as $c) {
                    fputcsv($handle, [
                        $c->id,
                        $c->company_name,
                        $c->department,
                        $c->contact_name,
                        $c->honorific,
                        $c->formatted_postal_code,
                        $c->address1,
                        $c->address2,
                        $c->phone,
                        $c->email,
                        $c->user?->name,
                        $c->created_at?->format('Y-m-d H:i:s'),
                    ]);
                }
            });

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function projects(): StreamedResponse
    {
        $filename = 'projects_' . now()->format('Ymd_His') . '.csv';
        $statuses = ProjectController::STATUS_LABELS;

        return response()->streamDownload(function () use ($statuses) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'ID', '案件名', '取引先顧客', '進捗ステータス',
                '開始予定日', '納期・完了予定日', '予定予算(円)', '案件担当者', '登録日時'
            ]);

            Project::with(['customer', 'user'])->orderBy('id')->chunk(200, function ($projects) use ($handle, $statuses) {
                foreach ($projects as $p) {
                    fputcsv($handle, [
                        $p->id,
                        $p->title,
                        $p->customer?->company_name,
                        $statuses[$p->status] ?? $p->status,
                        $p->start_date?->format('Y-m-d'),
                        $p->due_date?->format('Y-m-d'),
                        $p->budget,
                        $p->user?->name,
                        $p->created_at?->format('Y-m-d H:i:s'),
                    ]);
                }
            });

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function documents(): StreamedResponse
    {
        $filename = 'documents_' . now()->format('Ymd_His') . '.csv';
        $statuses = DocumentController::STATUS_LABELS;

        return response()->streamDownload(function () use ($statuses) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'ID', '帳票種別', '帳票番号', '件名', '宛先顧客', '関連案件',
                '発行日', '期限', 'ステータス', '税抜小計(円)', '消費税(円)', '税込合計(円)', '発行担当者'
            ]);

            Document::with(['customer', 'project', 'user'])->orderBy('id')->chunk(200, function ($docs) use ($handle, $statuses) {
                foreach ($docs as $d) {
                    fputcsv($handle, [
                        $d->id,
                        $d->isEstimate() ? '見積書' : '請求書',
                        $d->document_number,
                        $d->title,
                        $d->customer?->company_name,
                        $d->project?->title,
                        $d->issue_date?->format('Y-m-d'),
                        $d->due_date?->format('Y-m-d'),
                        $statuses[$d->status] ?? $d->status,
                        $d->subtotal,
                        $d->tax_amount,
                        $d->total_amount,
                        $d->user?->name,
                    ]);
                }
            });

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
