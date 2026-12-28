@extends('layouts.admin')

@section('title', 'Stock Movement Details')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Stock Movement Details</h1>
        <p class="text-[var(--color-steel)] mt-1">{{ $stockMovement->reference ?? 'Movement' }}</p>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    <div>
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Movement Information</h2>
        <dl class="space-y-2">
            <dt class="text-sm font-medium text-[var(--color-steel)]">Movement Type</dt>
            <dd class="text-[var(--color-steel)]">{{ ucfirst($stockMovement->movement_type) }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Batch</dt>
            <dd class="font-mono text-[var(--color-ink)]">{{ $stockMovement->batch->batch_number ?? 'N/A' }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Quantity</dt>
            <dd class="font-mono text-[var(--color-ink)]">{{ number_format($stockMovement->quantity, 2) }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Movement Date</dt>
            <dd class="text-[var(--color-steel)]">{{ $stockMovement->movement_date?->format('d/m/Y') }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Reason</dt>
            <dd class="text-[var(--color-steel)]">{{ $stockMovement->reason ?: '-' }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Location</dt>
            <dd class="text-[var(--color-steel)]">{{ $stockMovement->location->name ?? 'N/A' }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Reference</dt>
            <dd class="text-[var(--color-steel)]">{{ $stockMovement->reference ?: '-' }}</dd>
        </dl>
    </div>

    <div>
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4 mt-6">Related Records</h2>
        <dl class="space-y-2">
            <dt class="text-sm font-medium text-[var(--color-steel)]">Batch</dt>
            <dd class="text-[var(--color-steel)]">
                <a href="{{ route('admin.erp.inventory.batches.show', $stockMovement->batch_id) }}"
                   class="hover:text-[var(--color-ink)]">
                    {{ $stockMovement->batch->batch_number ?? 'N/A' }}
                </a>
            </dd>
        </dl>
    </div>
</div>

@endsection
