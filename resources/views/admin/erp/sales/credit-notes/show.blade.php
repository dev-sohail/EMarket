@extends('layouts.admin')

@section('title', 'Credit Note Details')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Credit Note Details</h1>
        <p class="text-[var(--color-steel)] mt-1">{{ $creditNote->cn_number }}</p>
    </div>
    <a href="{{ route('admin.erp.sales.credit-notes.edit', $creditNote) }}"
       class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Edit
    </a>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    <div>
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Credit Note Information</h2>
        <dl class="space-y-2">
            <dt class="text-sm font-medium text-[var(--color-steel)]">Credit Note Number</dt>
            <dd class="font-mono text-[var(--color-ink)]">{{ $creditNote->cn_number }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Invoice</dt>
            <dd class="text-[var(--color-steel)]">
                @if($creditNote->invoice)
                    <a href="{{ route('admin.erp.sales.invoices.show', $creditNote->invoice) }}"
                       class="hover:text-[var(--color-ink)]">
                        {{ $creditNote->invoice->invoice_number }}
                    </a>
                @else
                    N/A
                @endif
            </dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Customer</dt>
            <dd class="text-[var(--color-steel)]">{{ $creditNote->customer->name ?? 'N/A' }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Credit Note Date</dt>
            <dd class="text-[var(--color-steel)]">{{ $creditNote->cn_date?->format('d/m/Y') }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Reason</dt>
            <dd class="text-[var(--color-steel)]">{{ ucfirst(str_replace('_', ' ', $creditNote->reason)) }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Status</dt>
            <dd class="{{ in_array($creditNote->status, ['applied', 'issued']) ? 'text-[var(--color-sale)]' : 'text-[var(--color-amber-light)]' }}">
                {{ ucfirst($creditNote->status) }}
            </dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Total Amount</dt>
            <dd class="font-mono text-[var(--color-ink)]">{{ number_format($creditNote->total_amount, 2) }}</dd>
        </dl>
    </div>

    <div>
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4 mt-6">Related Records</h2>
        <dl class="space-y-2">
            <dt class="text-sm font-medium text-[var(--color-steel)]">Journal Entry</dt>
            <dd class="text-[var(--color-steel)]">{{ $creditNote->journalEntry->je_number ?? 'N/A' }}</dd>
        </dl>
    </div>
</div>

@endsection
