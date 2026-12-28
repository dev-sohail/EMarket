@extends('layouts.admin')

@section('title', 'Batch Details')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Batch Details</h1>
        <p class="text-[var(--color-steel)] mt-1">{{ $batch->batch_number }}</p>
    </div>
    <a href="{{ route('admin.erp.inventory.batches.edit', $batch) }}"
       class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Edit
    </a>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    <div>
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Batch Information</h2>
        <dl class="space-y-2">
            <dt class="text-sm font-medium text-[var(--color-steel)]">Batch Number</dt>
            <dd class="font-mono text-[var(--color-ink)]">{{ $batch->batch_number }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Product</dt>
            <dd class="text-[var(--color-steel)]">{{ $batch->product->name ?? 'N/A' }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Received Date</dt>
            <dd class="text-[var(--color-steel)]">{{ $batch->received_date?->format('d/m/Y') }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Expiry Date</dt>
            <dd class="text-[var(--color-steel)]">{{ $batch->expiry_date?->format('d/m/Y') }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Unit Cost</dt>
            <dd class="font-mono text-[var(--color-ink)]">{{ number_format($batch->unit_cost, 2) }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Supplier</dt>
            <dd class="text-[var(--color-steel)]">{{ $batch->supplier->name ?? 'N/A' }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Status</dt>
            <dd class="{{ $batch->status == 'expired' ? 'text-[var(--color-red)]' : 'text-[var(--color-sale)]' }}">
                {{ ucfirst(str_replace('_', ' ', $batch->status)) }}
            </dd>
        </dl>
    </div>

    <div>
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4 mt-6">Related Records</h2>
        <dl class="space-y-2">
            <dt class="text-sm font-medium text-[var(--color-steel)]">Stock Movements</dt>
            <dd class="text-[var(--color-steel)]">{{ $batch->stockMovements->count() }} {{ $batch->stockMovements->count() > 1 ? 'movements' : 'movement' }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Invoice Lines</dt>
            <dd class="text-[var(--color-steel)]">{{ $batch->invoiceLines->count() }} {{ $batch->invoiceLines->count() > 1 ? 'lines' : 'line' }}</dd>
        </dl>
    </div>
</div>

@endsection
