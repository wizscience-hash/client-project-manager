<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Models\Customer;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public const STATUS_LABELS = [
        'negotiating' => '商談中',
        'in_progress' => '進行中',
        'completed'   => '完了',
        'lost'        => '失注',
    ];

    public function index(Request $request): View
    {
        $query = Project::with(['customer', 'user']);

        // キーワード検索（案件名・顧客会社名）
        if ($request->filled('keyword')) {
            $keyword = $request->keyword;
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                  ->orWhereHas('customer', function ($cq) use ($keyword) {
                      $cq->where('company_name', 'like', "%{$keyword}%");
                  });
            });
        }

        // ステータス絞り込み
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // 担当者絞り込み
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        $projects = $query->latest()->paginate(15)->withQueryString();
        $users = User::orderBy('id')->get();
        $statuses = self::STATUS_LABELS;

        return view('projects.index', compact('projects', 'users', 'statuses'));
    }

    public function create(Request $request): View
    {
        $customers = Customer::orderBy('company_name')->get();
        $users = User::orderBy('id')->get();
        $statuses = self::STATUS_LABELS;
        $selectedCustomerId = $request->query('customer_id');

        return view('projects.create', compact('customers', 'users', 'statuses', 'selectedCustomerId'));
    }

    public function store(StoreProjectRequest $request): RedirectResponse
    {
        $project = Project::create($request->validated());

        return redirect()
            ->route('projects.show', $project)
            ->with('status', '案件を登録しました。');
    }

    public function show(Project $project): View
    {
        $project->load(['customer', 'user', 'documents.user']);
        $statuses = self::STATUS_LABELS;

        return view('projects.show', compact('project', 'statuses'));
    }

    public function edit(Project $project): View
    {
        $customers = Customer::orderBy('company_name')->get();
        $users = User::orderBy('id')->get();
        $statuses = self::STATUS_LABELS;

        return view('projects.edit', compact('project', 'customers', 'users', 'statuses'));
    }

    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse
    {
        $project->update($request->validated());

        return redirect()
            ->route('projects.show', $project)
            ->with('status', '案件情報を更新しました。');
    }

    public function destroy(Project $project): RedirectResponse
    {
        $project->delete(); // SoftDeletes（論理削除）

        return redirect()
            ->route('projects.index')
            ->with('status', '案件「' . $project->title . '」を削除しました（ゴミ箱から復元可能です）。');
    }
}
