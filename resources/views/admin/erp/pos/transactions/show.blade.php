@extends('layouts.admin')

@section('title', 'POS Transaction Details')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Transaction Details</h1>
        <p class="text-[var(--color-steel)] mt-1">{{ $transaction->offline_id ?? $transaction->_id }}</p>
    </div>
    <a href="{{ route('admin.erp.pos.transactions.index') }}"
        class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Back to List
    </a>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    <div>
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Transaction Information</h2>
        <dl class="space-y-2">
            <dt class="text-sm font-medium text-[var(--color-steel)]">Offline ID</dt>
            <dd class="font-mono text-[var(--color-ink)]">{{ $transaction->offline_id ?? $transaction->_id }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Type</dt>
            <dd class="text-[var(--color-steel)]">{{ ucfirst($transaction->type) }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Amount</dt>
            <dd class="font-mono text-[var(--color-ink)]">{{ number_format($transaction->amount ?? 0, 2) }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Payment Method</dt>
            <dd class="text-[var(--color-steel)]">{{ $transaction->paymentMethod->name ?? 'N/A' }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Sync Status</dt>
            <dd class="{{ ($transaction->sync_status ?? '') == 'synced' ? 'text-[var(--color-sale)]' : 'text-[var(--color-amber-light)]' }}">
                {{ ucfirst($transaction->sync_status ?? 'pending') }}
            </dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Date</dt>
            <dd class="text-[var(--color-steel)]">{{ $transaction->created_at?->format('d/m/Y H:i') }}</dd>
        </dl>
    </div>

    <div>
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4 mt-6">Related Records</h2>
        <dl class="space-y-2">
            <dt class="text-sm font-medium text-[var(--color-steel)]">Invoice</dt>
            <dd class="text-[var(--color-steel)]">{{ $transaction->invoice->_id ?? 'N/A' }}</dd>
        </dl>
    </div>
</div>

@endsection