@extends('layouts.admin')

@section('title', 'Edit Account')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Edit Account</h1>
        <p class="text-[var(--color-steel)] mt-1">{{ $account->account_code }} - {{ $account->account_name }}</p>
    </div>
    <a href="{{ route('admin.erp.accounting.accounts.show', $account) }}"
       class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Back to Details
    </a>
</div>

<form method="POST" action="{{ route('admin.erp.accounting.accounts.update', $account) }}" class="space-y-6">
    @csrf
    @method('PUT')

    <div class="bg-white rounded-xl border border-[var(--color-line)] p-6">
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Account Details</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Company</label>
                <select name="company_id" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    @foreach($companies as $company)
                        <option value="{{ $company->_id }}" {{ $account->company_id == $company->_id ? 'selected' : '' }}>
                            {{ $company->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Account Code <span class="text-[var(--color-red)]">*</span></label>
                <input type="text" name="account_code" value="{{ $account->account_code }}" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Account Name <span class="text-[var(--color-red)]">*</span></label>
                <input type="text" name="account_name" value="{{ $account->account_name }}" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Parent Account</label>
                <select name="parent_id" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    <option value="">None</option>
                    @foreach($parentAccounts as $parent)
                        <option value="{{ $parent->_id }}" {{ $account->parent_id == $parent->_id ? 'selected' : '' }}>
                            {{ $parent->account_code }} - {{ $parent->account_name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mt-4">
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Account Type</label>
                <select name="type" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    @foreach(['asset', 'liability', 'equity', 'income', 'expense', 'cost_of_goods_sold'] as $type)
                        <option value="{{ $type }}" {{ $account->type == $type ? 'selected' : '' }}>
                            {{ ucfirst(str_replace('_', ' ', $type)) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Is Active</label>
                <input type="checkbox" name="is_active" {{ $account->is_active ? 'checked' : '' }} class="rounded bg-white border border-[var(--color-line)] text-[var(--color-red)] focus:ring-[var(--color-red)]">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Tax Group</label>
                <select name="tax_group" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    @foreach(['', 'gst', 'vat', 'hst', 'pst', 'none'] as $group)
                        <option value="{{ $group }}" {{ $account->tax_group == $group ? 'selected' : '' }}>
                            {{ $group ? ucfirst($group) : 'None' }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mt-4">
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Opening Balance</label>
                <input type="number" name="opening_balance" step="0.01" min="0" value="{{ $account->opening_balance }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Account Order</label>
                <input type="number" name="account_order" value="{{ $account->account_order }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div class="lg:col-span-4">
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Notes</label>
                <textarea name="notes" rows="2" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">{{ $account->notes }}</textarea>
            </div>
        </div>
    </div>

    <div class="flex justify-end gap-3 pt-4 border-t border-[var(--color-line)]">
        <a href="{{ route('admin.erp.accounting.accounts.show', $account) }}" class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-6 py-2.5 rounded-lg font-medium transition-colors">Cancel</a>
        <button type="submit" class="bg-[var(--color-red)] hover:bg-[var(--color-red)]/90 text-white px-6 py-2.5 rounded-lg font-medium transition-colors flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            Update Account
        </button>
    </div>
</form>

@endsection
