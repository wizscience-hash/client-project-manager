<?php

namespace App\Http\Requests;

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $query = Customer::with('user');

        // キーワード検索（会社名・担当者名・電話番号）
        if ($request->filled('keyword')) {
            $keyword = $request->keyword;
            $query->where(function ($q) use ($keyword) {
                $q->where('company_name', 'like', "%{$keyword}%")
                  ->orWhere('contact_name', 'like', "%{$keyword}%")
                  ->orWhere('phone', 'like', "%{$keyword}%");
            });
        }

        // 主担当者絞り込み
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        $customers = $query->latest()->paginate(15)->withQueryString();
        $users = User::orderBy('id')->get();

        return view('customers.index', compact('customers', 'users'));
    }

    public function create(): View
    {
        $users = User::orderBy('id')->get();
        return view('customers.create', compact('users'));
    }

    public function store(StoreCustomerRequest $request): RedirectResponse
    {
        $customer = Customer::create($request->validated());

        return redirect()
            ->route('customers.show', $customer)
            ->with('status', '顧客情報を登録しました。');
    }

    public function show(Customer $customer): View
    {
        $customer->load(['user', 'projects.user', 'documents.user']);

        return view('customers.show', compact('customer'));
    }

    public function edit(Customer $customer): View
    {
        $users = User::orderBy('id')->get();
        return view('customers.edit', compact('customer', 'users'));
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): RedirectResponse
    {
        $customer->update($request->validated());

        return redirect()
            ->route('customers.show', $customer)
            ->with('status', '顧客情報を更新しました。');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $customer->delete(); // SoftDeletes（論理削除）

        return redirect()
            ->route('customers.index')
            ->with('status', '顧客「' . $customer->company_name . '」を削除しました（ゴミ箱から復元可能です）。');
    }
}
