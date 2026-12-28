@extends('layouts.admin')

@section('title', 'Account Details')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Account Details</h1>
        <p class="text-[var(--color-steel)] mt-1">{{ $account->account_code }} - {{ $account->account_name }}</p>
    </div>
    <a href="{{ route('admin.erp.accounting.accounts.edit', $account) }}"
       class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Edit
    </a>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    <div>
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Account Information</h2>
        <dl class="space-y-2">
            <dt class="text-sm font-medium text-[var(--color-steel)]">Account Code</dt>
            <dd class="font-mono text-[var(--color-ink)]">{{ $account->account_code }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Account Name</dt>
            <dd class="font-medium text-[var(--color-ink)]">{{ $account->account_name }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Account Type</dt>
            <dd class="text-[var(--color-steel)]">{{ ucfirst(str_replace('_', ' ', $account->type)) }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Parent Account</dt>
            <dd class="text-[var(--color-steel)]">
                @if($account->parent)
                    <a href="{{ route('admin.erp.accounting.accounts.show', $account->parent) }}" class="hover:text-[var(--color-ink)]">
                        {{ $account->parent->account_code }} - {{ $account->parent->account_name }}
                    </a>
                @else
                    None
                @endif
            </dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Is Active</dt>
            <dd class="{{ $account->is_active ? 'text-[var(--color-sale)]' : 'text-[var(--color-red)]' }}">
                {{ $account->is_active ? 'Active' : 'Inactive' }}
            </dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Tax Group</dt>
            <dd class="text-[var(--color-steel)]">{{ $account->tax_group ? ucfirst($account->tax_group) : 'None' }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Opening Balance</dt>
            <dd class="font-mono text-[var(--color-ink)]">{{ number_format($account->opening_balance, 2) }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Account Order</dt>
            <dd class="text-[var(--color-steel)]">{{ $account->account_order }}</dd>
        </dl>
    </div>

    <div>
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4 mt-6">Balance Summary</h2>
        <dl class="space-y-2">
            <dt class="text-sm font-medium text-[var(--color-steel)]">Total Debits</dt>
            <dd class="font-mono text-[var(--color-ink)]">{{ number_format($account->total_debits ?? 0, 2) }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Total Credits</dt>
            <dd class="font-mono text-[var(--color-ink)]">{{ number_format($account->total_credits ?? 0, 2) }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Balance</dt>
            <dd class="font-mono text-[var(--color-ink)]">{{ number_format($account->balance ?? 0, 2) }}</dd>
        </dl>

        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4 mt-6">Related Records</h2>
        <dl class="space-y-2">
            <dt class="text-sm font-medium text-[var(--color-steel)]">Journal Entries</dt>
            <dd class="text-[var(--color-steel)]">{{ $account->journalLines->count() }} {{ $account->journalLines->count() > 1 ? 'entries' : 'entry' }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Bank Accounts</dt>
            <dd class="text-[var(--color-steel)]">{{ $account->bankAccounts->count() }} {{ $account->bankAccounts->count() > 1 ? 'accounts' : 'account' }}</dd>
        </dl>
    </div>
</div>

@endsection
