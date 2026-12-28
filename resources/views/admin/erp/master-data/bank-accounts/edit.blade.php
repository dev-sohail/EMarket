@extends('layouts.admin')

@section('title', 'Edit Bank Account')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Edit Bank Account</h1>
        <p class="text-[var(--color-steel)] mt-1">{{ $bankAccount->bank_name }} ({{ $bankAccount->account_number }})</p>
    </div>
    <a href="{{ route('admin.erp.master-data.bank-accounts.show', $bankAccount) }}"
       class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Back to Details
    </a>
</div>

<form method="POST" action="{{ route('admin.erp.master-data.bank-accounts.update', $bankAccount) }}" class="space-y-6">
    @csrf
    @method('PUT')

    {{-- Bank Account Details --}}
    <div class="bg-white rounded-xl border border-[var(--color-line)] p-6">
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Bank Account Details</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Company</label>
                <select name="company_id" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    @foreach($companies as $company)
                        <option value="{{ $company->_id }}" {{ $bankAccount->company_id == $company->_id ? 'selected' : '' }}>
                            {{ $company->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Account Title <span class="text-[var(--color-red)]">*</span></label>
                <input type="text" name="account_title" value="{{ $bankAccount->account_title }}" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Account Number <span class="text-[var(--color-red)]">*</span></label>
                <input type="text" name="account_number" value="{{ $bankAccount->account_number }}" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Bank Name <span class="text-[var(--color-red)]">*</span></label>
                <input type="text" name="bank_name" value="{{ $bankAccount->bank_name }}" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mt-4">
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Branch Name</label>
                <input type="text" name="branch_name" value="{{ $bankAccount->branch_name }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Branch Code</label>
                <input type="text" name="branch_code" value="{{ $bankAccount->branch_code }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">SWIFT / BIC</label>
                <input type="text" name="swift_code" value="{{ $bankAccount->swift_code }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">IBAN</label>
                <input type="text" name="iban" value="{{ $bankAccount->iban }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mt-4">
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Currency <span class="text-[var(--color-red)]">*</span></label>
                <select name="currency" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    @foreach(['PKR', 'USD', 'EUR', 'GBP', 'SAR', 'AED'] as $curr)
                        <option value="{{ $curr }}" {{ $bankAccount->currency == $curr ? 'selected' : '' }}>{{ $curr }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Account Type <span class="text-[var(--color-red)]">*</span></label>
                <select name="account_type" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    <option value="current" {{ $bankAccount->account_type == 'current' ? 'selected' : '' }}>Current Account</option>
                    <option value="savings" {{ $bankAccount->account_type == 'savings' ? 'selected' : '' }}>Savings Account</option>
                    <option value="loan" {{ $bankAccount->account_type == 'loan' ? 'selected' : '' }}>Loan Account</option>
                    <option value="credit_card" {{ $bankAccount->account_type == 'credit_card' ? 'selected' : '' }}>Credit Card</option>
                    <option value="other" {{ $bankAccount->account_type == 'other' ? 'selected' : '' }}>Other</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Opening Balance</label>
                <input type="number" name="opening_balance" step="0.01" min="0" value="{{ $bankAccount->opening_balance }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Current Balance</label>
                <input type="number" name="current_balance" step="0.01" min="0" value="{{ $bankAccount->current_balance }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mt-4">
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Status</label>
                <div class="flex">
                    <label class="flex items-center px-2 py-0.5 rounded bg-[var(--color-paper-dim)] text-xs font-medium text-[var(--color-steel)] mr-2 cursor-pointer">
                        <input type="radio" name="is_active" value="1" {{ $bankAccount->is_active ? 'checked' : '' }} class="rounded bg-white border border-[var(--color-line)] text-[var(--color-red)] focus:ring-[var(--color-red)]">
                        <span>Active</span>
                    </label>
                    <label class="flex items-center px-2 py-0.5 rounded bg-[var(--color-paper-dim)] text-xs font-medium text-[var(--color-steel)] cursor-pointer">
                        <input type="radio" name="is_active" value="0" {{ ! $bankAccount->is_active ? 'checked' : '' }} class="rounded bg-white border border-[var(--color-line)] text-[var(--color-red)] focus:ring-[var(--color-red)]">
                        <span>Inactive</span>
                    </label>
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Is Default</label>
                <input type="checkbox" name="is_default" {{ $bankAccount->is_default ? 'checked' : '' }} class="rounded bg-white border border-[var(--color-line)] text-[var(--color-red)] focus:ring-[var(--color-red)]">
            </div>
        </div>
    </div>

    {{-- Actions --}}
    <div class="flex justify-end gap-3 pt-4 border-t border-[var(--color-line)]">
        <a href="{{ route('admin.erp.master-data.bank-accounts.show', $bankAccount) }}" class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-6 py-2.5 rounded-lg font-medium transition-colors">
            Cancel
        </a>
        <button type="submit" class="bg-[var(--color-red)] hover:bg-[var(--color-red)]/90 text-white px-6 py-2.5 rounded-lg font-medium transition-colors flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            Update Bank Account
        </button>
    </div>
</form>

@endsection
