<?php

namespace App\Modules\Erp\Http\Controllers\Admin;

use App\Http\Controllers\Admin\BaseController;
use App\Models\Account;
use App\Models\BankAccount;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BankAccountController extends BaseController
{
    public function index(Request $request)
    {
        $query = BankAccount::with(['company', 'glAccount'])
            ->orderBy('name');

        if ($request->filled('company_id')) {
            $query->where('company_id', $request->company_id);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('account_number', 'like', "%{$search}%")
                    ->orWhere('bank_name', 'like', "%{$search}%");
            });
        }
        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }
        if ($request->filled('type')) {
            $query->where('account_type', $request->account_type);
        }

        $bankAccounts = $query->paginate(25)->withQueryString();
        $companies = Company::where('is_active', true)->get(['_id', 'name']);
        $accountTypes = ['current', 'savings', 'loan', 'credit_card', 'other'];
        $currencies = ['PKR', 'USD', 'EUR', 'GBP', 'SAR', 'AED'];

        return view('admin.erp.master-data.bank-accounts.index', compact('bankAccounts', 'companies', 'accountTypes', 'currencies'));
    }

    public function create()
    {
        $companies = Company::where('is_active', true)->get(['_id', 'name']);
        $accountTypes = ['current', 'savings', 'loan', 'credit_card', 'other'];
        $currencies = ['PKR', 'USD', 'EUR', 'GBP', 'SAR', 'AED'];
        $glAccounts = Account::where('is_active', true)
            ->where('is_control', false)
            ->where('type', 'asset')
            ->where('sub_type', 'bank')
            ->orderBy('code')
            ->get(['_id', 'code', 'name']);

        return view('admin.erp.master-data.bank-accounts.create', compact('companies', 'accountTypes', 'currencies', 'glAccounts'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,_id',
            'gl_account_id' => 'nullable|exists:accounts,_id',
            'name' => 'required|string|max:100',
            'account_number' => 'required|string|max:50',
            'bank_name' => 'required|string|max:255',
            'branch_name' => 'nullable|string|max:255',
            'branch_code' => 'nullable|string|max:50',
            'swift_code' => 'nullable|string|max:20',
            'iban' => 'nullable|string|max:50',
            'account_type' => 'required|in:current,savings,loan,credit_card,other',
            'currency' => 'required|string|size:3',
            'opening_balance' => 'nullable|numeric',
            'current_balance' => 'nullable|numeric',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
        ]);

        $validated['is_active'] = $validated['is_active'] ?? true;
        $validated['is_default'] = $validated['is_default'] ?? false;
        $validated['opening_balance'] = $validated['opening_balance'] ?? 0;
        $validated['current_balance'] = $validated['current_balance'] ?? $validated['opening_balance'] ?? 0;

        // If this is set as default, unset other defaults for this company
        if ($validated['is_default']) {
            BankAccount::where('company_id', $validated['company_id'])
                ->where('is_default', true)
                ->update(['is_default' => false]);
        }

        DB::beginTransaction();
        try {
            $bankAccount = BankAccount::create($validated);
            DB::commit();

            return redirect()->route('admin.erp.master-data.bank-accounts.show', $bankAccount)
                ->with('success', 'Bank Account created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to create Bank Account: '.$e->getMessage());
        }
    }

    public function show(BankAccount $bankAccount)
    {
        $bankAccount->load(['company', 'glAccount', 'payments']);

        return view('admin.erp.master-data.bank-accounts.show', compact('bankAccount'));
    }

    public function edit(BankAccount $bankAccount)
    {
        $companies = Company::where('is_active', true)->get(['_id', 'name']);
        $accountTypes = ['current', 'savings', 'loan', 'credit_card', 'other'];
        $currencies = ['PKR', 'USD', 'EUR', 'GBP', 'SAR', 'AED'];
        $glAccounts = Account::where('is_active', true)
            ->where('is_control', false)
            ->where('type', 'asset')
            ->where('sub_type', 'bank')
            ->orderBy('code')
            ->get(['_id', 'code', 'name']);

        return view('admin.erp.master-data.bank-accounts.edit', compact('bankAccount', 'companies', 'accountTypes', 'currencies', 'glAccounts'));
    }

    public function update(Request $request, BankAccount $bankAccount)
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,_id',
            'gl_account_id' => 'nullable|exists:accounts,_id',
            'name' => 'required|string|max:100',
            'account_number' => 'required|string|max:50',
            'bank_name' => 'required|string|max:255',
            'branch_name' => 'nullable|string|max:255',
            'branch_code' => 'nullable|string|max:50',
            'swift_code' => 'nullable|string|max:20',
            'iban' => 'nullable|string|max:50',
            'account_type' => 'required|in:current,savings,loan,credit_card,other',
            'currency' => 'required|string|size:3',
            'opening_balance' => 'nullable|numeric',
            'current_balance' => 'nullable|numeric',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
        ]);

        $validated['is_active'] = $validated['is_active'] ?? true;
        $validated['is_default'] = $validated['is_default'] ?? false;

        // If this is set as default, unset other defaults for this company
        if ($validated['is_default']) {
            BankAccount::where('company_id', $validated['company_id'])
                ->where('_id', '!=', $bankAccount->_id)
                ->where('is_default', true)
                ->update(['is_default' => false]);
        }

        DB::beginTransaction();
        try {
            $bankAccount->update($validated);
            DB::commit();

            return redirect()->route('admin.erp.master-data.bank-accounts.show', $bankAccount)
                ->with('success', 'Bank Account updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to update Bank Account: '.$e->getMessage());
        }
    }

    public function destroy(BankAccount $bankAccount)
    {
        if ($bankAccount->payments()->exists()) {
            return back()->with('error', 'Cannot delete bank account with existing payments.');
        }

        $bankAccount->delete();

        return redirect()->route('admin.erp.master-data.bank-accounts.index')
            ->with('success', 'Bank Account deleted successfully.');
    }

    public function toggleStatus(Request $request, BankAccount $bankAccount)
    {
        $bankAccount->update(['is_active' => ! $bankAccount->is_active]);

        return back()->with('success', 'Bank Account status updated.');
    }

    public function reconcile(Request $request, BankAccount $bankAccount)
    {
        $validated = $request->validate([
            'statement_date' => 'required|date',
            'statement_balance' => 'required|numeric',
            'notes' => 'nullable|string',
        ]);

        $difference = $validated['statement_balance'] - $bankAccount->current_balance;

        $bankAccount->update([
            'last_reconciled_date' => $validated['statement_date'],
            'last_reconciled_balance' => $validated['statement_balance'],
            'last_reconciled_by' => auth()->id(),
            'last_reconciled_at' => now(),
            'reconciliation_notes' => $validated['notes'],
        ]);

        return back()->with('success', 'Bank account reconciled. Difference: '.number_format($difference, 2));
    }
}
