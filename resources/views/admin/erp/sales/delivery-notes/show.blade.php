@extends('layouts.admin')

@section('title', 'Delivery Note Details')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Delivery Note Details</h1>
        <p class="text-[var(--color-steel)] mt-1">{{ $deliveryNote->dn_number }}</p>
    </div>
    <a href="{{ route('admin.erp.sales.delivery-notes.edit', $deliveryNote) }}"
       class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Edit
    </a>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    <div>
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Delivery Note Information</h2>
        <dl class="space-y-2">
            <dt class="text-sm font-medium text-[var(--color-steel)]">DN Number</dt>
            <dd class="font-mono text-[var(--color-ink)]">{{ $deliveryNote->dn_number }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Order</dt>
            <dd class="text-[var(--color-steel)]">{{ $deliveryNote->order->order_number ?? 'N/A' }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Status</dt>
            <dd class="{{ in_array($deliveryNote->status, ['delivered']) ? 'text-[var(--color-sale)]' : 'text-[var(--color-amber-light)]' }}">
                {{ ucfirst(str_replace('_', ' ', $deliveryNote->status)) }}
            </dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Delivered At</dt>
            <dd class="text-[var(--color-steel)]">{{ $deliveryNote->delivered_at?->format('d/m/Y H:i') }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Carrier</dt>
            <dd class="text-[var(--color-steel)]">{{ $deliveryNote->carrier ?? '-' }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Tracking Number</dt>
            <dd class="font-mono text-[var(--color-ink)]">{{ $deliveryNote->tracking_number ?? '-' }}</dd>
        </dl>
    </div>

    <div>
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4 mt-6">Related Records</h2>
        <dl class="space-y-2">
            <dt class="text-sm font-medium text-[var(--color-steel)]">Invoices</dt>
            <dd class="text-[var(--color-steel)]">
                @foreach($deliveryNote->invoices as $invoice)
                    <a href="{{ route('admin.erp.sales.invoices.show', $invoice) }}"
                       class="hover:text-[var(--color-ink)]">
                        {{ $invoice->invoice_number }}
                    </a>
                @endforeach
            </dd>
        </dl>
    </div>
</div>

@endsection
