<?php

namespace App\Modules\Erp\Http\Controllers\Admin;

use App\Http\Controllers\Admin\BaseController;
use App\Models\Account;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AccountController extends BaseController
{
    public function index(Request $request)
    {
        $query = Account::with(['company', 'parent'])
            ->whereHas('company', function ($q) {
                $q->where('is_active', true);
            })
            ->orderBy('code');

        if ($request->filled('company_id')) {
            $query->where('company_id', $request->company_id);
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('name_ur', 'like', "%{$search}%");
            });
        }

        $accounts = $query->paginate(50)->withQueryString();
        $companies = Company::where('is_active', true)->get(['_id', 'name']);
        $types = ['asset', 'liability', 'equity', 'revenue', 'expense'];
        $subTypes = [
            'asset' => ['current_asset', 'fixed_asset', 'intangible_asset', 'bank', 'cash', 'receivable', 'inventory', 'prepaid'],
            'liability' => ['current_liability', 'long_term_liability', 'payable', 'accrual', 'provision'],
            'equity' => ['share_capital', 'retained_earnings', 'reserves', 'current_year_earnings'],
            'revenue' => ['sales_revenue', 'service_revenue', 'other_income'],
            'expense' => ['cogs', 'operating_expense', 'depreciation', 'interest', 'tax'],
        ];

        return view('admin.erp.accounting.accounts.index', compact('accounts', 'companies', 'types', 'subTypes'));
    }

    public function create()
    {
        $companies = Company::where('is_active', true)->get(['_id', 'name']);
        $types = ['asset', 'liability', 'equity', 'revenue', 'expense'];
        $subTypes = [
            'asset' => ['current_asset', 'fixed_asset', 'intangible_asset', 'bank', 'cash', 'receivable', 'inventory', 'prepaid'],
            'liability' => ['current_liability', 'long_term_liability', 'payable', 'accrual', 'provision'],
            'equity' => ['share_capital', 'retained_earnings', 'reserves', 'current_year_earnings'],
            'revenue' => ['sales_revenue', 'service_revenue', 'other_income'],
            'expense' => ['cogs', 'operating_expense', 'depreciation', 'interest', 'tax'],
        ];
        $parentAccounts = Account::where('is_active', true)
            ->where('is_control', true)
            ->get(['_id', 'code', 'name', 'type']);

        $currencies = ['PKR', 'USD', 'EUR', 'GBP', 'SAR', 'AED'];

        return view('admin.erp.accounting.accounts.create', compact('companies', 'types', 'subTypes', 'parentAccounts', 'currencies'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,_id',
            'code' => ['required', 'string', 'max:20', Rule::unique('accounts', 'code')->where('company_id', $request->company_id)],
            'name' => 'required|string|max:255',
            'name_ur' => 'nullable|string|max:255',
            'type' => 'required|in:asset,liability,equity,revenue,expense',
            'sub_type' => 'nullable|string|max:50',
            'parent_id' => 'nullable|exists:accounts,_id',
            'currency' => 'required|string|size:3',
            'is_control' => 'boolean',
            'is_active' => 'boolean',
            'opening_balance' => 'nullable|numeric',
        ]);

        $validated['is_control'] = $validated['is_control'] ?? false;
        $validated['is_active'] = $validated['is_active'] ?? true;
        $validated['opening_balance'] = $validated['opening_balance'] ?? 0;
        $validated['account_type_id'] = $this->resolveAccountTypeId($validated['type']);

        DB::beginTransaction();
        try {
            $account = Account::create($validated);
            DB::commit();

            return redirect()->route('admin.erp.accounting.accounts.show', $account)
                ->with('success', 'Account created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to create Account.');
        }
    }

    public function show(Account $account)
    {
        $account->load(['company', 'parent', 'children', 'journalLines.journalEntry']);
        $balance = $this->calculateAccountBalance($account);

        return view('admin.erp.accounting.accounts.show', compact('account', 'balance'));
    }

    public function edit(Account $account)
    {
        $companies = Company::where('is_active', true)->get(['_id', 'name']);
        $types = ['asset', 'liability', 'equity', 'revenue', 'expense'];
        $subTypes = [
            'asset' => ['current_asset', 'fixed_asset', 'intangible_asset', 'bank', 'cash', 'receivable', 'inventory', 'prepaid'],
            'liability' => ['current_liability', 'long_term_liability', 'payable', 'accrual', 'provision'],
            'equity' => ['share_capital', 'retained_earnings', 'reserves', 'current_year_earnings'],
            'revenue' => ['sales_revenue', 'service_revenue', 'other_income'],
            'expense' => ['cogs', 'operating_expense', 'depreciation', 'interest', 'tax'],
        ];
        $parentAccounts = Account::where('is_active', true)
            ->where('is_control', true)
            ->where('_id', '!=', $account->_id)
            ->get(['_id', 'code', 'name', 'type']);
        $currencies = ['PKR', 'USD', 'EUR', 'GBP', 'SAR', 'AED'];

        return view('admin.erp.accounting.accounts.edit', compact('account', 'companies', 'types', 'subTypes', 'parentAccounts', 'currencies'));
    }

    public function update(Request $request, Account $account)
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,_id',
            'code' => ['required', 'string', 'max:20', Rule::unique('accounts', 'code')->where('company_id', $request->company_id)->ignore($account->_id, '_id')],
            'name' => 'required|string|max:255',
            'name_ur' => 'nullable|string|max:255',
            'type' => 'required|in:asset,liability,equity,revenue,expense',
            'sub_type' => 'nullable|string|max:50',
            'parent_id' => ['nullable', 'exists:accounts,_id', Rule::notIn([$account->_id])],
            'currency' => 'required|string|size:3',
            'is_control' => 'boolean',
            'is_active' => 'boolean',
            'opening_balance' => 'nullable|numeric',
        ]);

        $validated['is_control'] = $validated['is_control'] ?? false;
        $validated['is_active'] = $validated['is_active'] ?? true;
        $validated['account_type_id'] = $this->resolveAccountTypeId($validated['type']);

        DB::beginTransaction();
        try {
            $account->update($validated);
            DB::commit();

            return redirect()->route('admin.erp.accounting.accounts.show', $account)
                ->with('success', 'Account updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to update Account.');
        }
    }

    public function destroy(Account $account)
    {
        if ($account->journalLines()->exists()) {
            return back()->with('error', 'Cannot delete account with journal entries.');
        }
        if ($account->children()->exists()) {
            return back()->with('error', 'Cannot delete account with child accounts.');
        }

        $account->delete();

        return redirect()->route('admin.erp.accounting.accounts.index')
            ->with('success', 'Account deleted successfully.');
    }

    public function toggleStatus(Request $request, Account $account)
    {
        $account->update(['is_active' => ! $account->is_active]);

        return back()->with('success', 'Account status updated.');
    }

    private function calculateAccountBalance(Account $account)
    {
        $debits = $account->journalLines()->sum('debit');
        $credits = $account->journalLines()->sum('credit');

        $openingBalance = $account->opening_balance ?? 0;
        $currentBalance = $openingBalance + $debits - $credits;

        return [
            'opening_balance' => $openingBalance,
            'total_debits' => $debits,
            'total_credits' => $credits,
            'current_balance' => $currentBalance,
        ];
    }

    private function resolveAccountTypeId(string $type): string
    {
        $existing = DB::table('account_types')->where('code', $type)->first();
        if ($existing) {
            return $existing->_id;
        }

        $id = Str::uuid()->toString();

        DB::table('account_types')->insert([
            '_id' => $id,
            'code' => $type,
            'name' => ucfirst($type),
            'sort_order' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }

    public function tree()
    {
        $accounts = Account::with('children')
            ->where('is_active', true)
            ->whereNull('parent_id')
            ->whereHas('company', function ($q) {
                $q->where('is_active', true);
            })
            ->orderBy('code')
            ->get();

        return view('admin.erp.accounting.accounts.tree', compact('accounts'));
    }
}
