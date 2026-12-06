<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Document;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TrashController extends Controller
{
    public function index(): View
    {
        $trashedCustomers = Customer::onlyTrashed()->with('user')->orderByDesc('deleted_at')->get();
        $trashedProjects  = Project::onlyTrashed()->with(['customer', 'user'])->orderByDesc('deleted_at')->get();
        $trashedDocuments = Document::onlyTrashed()->with(['customer', 'user'])->orderByDesc('deleted_at')->get();

        return view('trash.index', compact(
            'trashedCustomers',
            'trashedProjects',
            'trashedDocuments'
        ));
    }

    public function restore(string $type, int $id): RedirectResponse
    {
        $model = match ($type) {
            'customer' => Customer::onlyTrashed()->findOrFail($id),
            'project'  => Project::onlyTrashed()->findOrFail($id),
            'document' => Document::onlyTrashed()->findOrFail($id),
            default    => abort(404),
        };

        $model->restore();

        $label = match ($type) {
            'customer' => '顧客「' . $model->company_name . '」',
            'project'  => '案件「' . $model->title . '」',
            'document' => '帳票「' . $model->document_number . '」',
        };

        return redirect()
            ->route('trash.index')
            ->with('status', $label . 'を復元しました。');
    }
}
