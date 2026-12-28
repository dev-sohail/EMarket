@extends('layouts.admin')

@section('title', 'Bank Account Details')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Bank Account Details</h1>
        <p class="text-[var(--color-steel)] mt-1">{{ $bankAccount->bank_name }} ({{ $bankAccount->account_number }})</p>
    </div>
    <a href="{{ route('admin.erp.master-data.bank-accounts.edit', $bankAccount) }}"
       class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Edit
    </a>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    <div>
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Bank Account Information</h2>
        <dl class="space-y-2">
            <dt class="text-sm font-medium text-[var(--color-steel)]">Account Title</dt>
            <dd class="font-medium text-[var(--color-ink)]">{{ $bankAccount->account_title }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Account Number</dt>
            <dd class="font-mono text-[var(--color-ink)]">{{ $bankAccount->account_number }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Bank Name</dt>
            <dd class="text-[var(--color-steel)]">{{ $bankAccount->bank_name }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Branch Name</dt>
            <dd class="text-[var(--color-steel)]">{{ $bankAccount->branch_name ?? '-' }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Branch Code</dt>
            <dd class="text-[var(--color-steel)]">{{ $bankAccount->branch_code ?? '-' }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">SWIFT / BIC</dt>
            <dd class="text-[var(--color-steel)]">{{ $bankAccount->swift_code ?? '-' }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">IBAN</dt>
            <dd class="text-[var(--color-steel)]">{{ $bankAccount->iban ?? '-' }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Currency</dt>
            <dd class="font-mono text-[var(--color-ink)]">{{ $bankAccount->currency }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Account Type</dt>
            <dd class="text-[var(--color-steel)]">{{ ucfirst(str_replace('_', ' ', $bankAccount->account_type)) }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Opening Balance</dt>
            <dd class="font-mono text-[var(--color-ink)]">{{ $bankAccount->currency }} {{ number_format($bankAccount->opening_balance ?? 0, 2) }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Current Balance</dt>
            <dd class="font-mono text-[var(--color-ink)]">{{ $bankAccount->currency }} {{ number_format($bankAccount->current_balance ?? 0, 2) }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Status</dt>
            <dd class="{{ $bankAccount->is_active ? 'text-[var(--color-sale)]' : 'text-[var(--color-red)]' }}">
                {{ $bankAccount->is_active ? 'Active' : 'Inactive' }}
            </dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Is Default</dt>
            <dd class="text-[var(--color-steel)]">{{ $bankAccount->is_default ? 'Yes' : 'No' }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Company</dt>
            <dd class="text-[var(--color-steel)]">
                <a href="{{ route('admin.erp.master-data.companies.show', $bankAccount->company) }}" class="hover:text-[var(--color-ink)]">
                    {{ $bankAccount->company->name ?? 'N/A' }}
                </a>
            </dd>
        </dl>
    </div>

    <div>
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">GL Account</h2>
        <dl class="space-y-2">
            <dt class="text-sm font-medium text-[var(--color-steel)]">Account ID</dt>
            <dd class="text-[var(--color-steel)]">{{ $bankAccount->account_id ?? '-' }}</dd>
        </dl>

        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4 mt-6">Reconciliation</h2>
        <dl class="space-y-2">
            <dt class="text-sm font-medium text-[var(--color-steel)]">Last Reconciled</dt>
            <dd class="text-[var(--color-steel)]">{{ $bankAccount->last_reconciled_at ? $bankAccount->last_reconciled_at->format('d/m/Y H:i') : 'Never' }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Reconciled Balance</dt>
            <dd class="font-mono text-[var(--color-ink)]">{{ $bankAccount->last_reconciled_balance ?? '-' }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Notes</dt>
            <dd class="text-[var(--color-steel)]">{{ $bankAccount->reconciliation_notes ?? '-' }}</dd>
        </dl>

        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4 mt-6">Related Records</h2>
        <dl class="space-y-2">
            <dt class="text-sm font-medium text-[var(--color-steel)]">Payments</dt>
            <dd class="text-[var(--color-steel)]">{{ $bankAccount->payments->count() }} {{ $bankAccount->payments->count() > 1 ? 'payments' : 'payment' }}</dd>
        </dl>
    </div>
</div>

@endsection
