@extends('layouts.admin')

@section('title', 'Quote Details: ' . $quote->quote_number)

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Quote Details</h1>
        <p class="text-[var(--color-steel)] mt-1">{{ $quote->quote_number }}</p>
    </div>
    <a href="{{ route('admin.erp.sales.quotes.edit', $quote) }}"
       class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Edit
    </a>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    <div>
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Quote Information</h2>
        <dl class="space-y-2">
            <dt class="text-sm font-medium text-[var(--color-steel)]">Quote Number</dt>
            <dd class="font-mono text-[var(--color-ink)]">{{ $quote->quote_number }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Customer</dt>
            <dd class="text-[var(--color-steel)]">
                <a href="#" class="hover:text-[var(--color-ink)]">{{ $quote->customer->name ?? 'N/A' }}</a>
            </dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Quote Date</dt>
            <dd class="text-[var(--color-steel)]">{{ $quote->quote_date?->format('d/m/Y') }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Valid Until</dt>
            <dd class="text-[var(--color-steel)]">{{ $quote->valid_until?->format('d/m/Y') }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Status</dt>
            <dd class="{{ in_array($quote->status, ['draft', 'sent']) ? 'text-[var(--color-amber-light)]' : (in_array($quote->status, ['accepted']) ? 'text-[var(--color-sale)]' : (in_array($quote->status, ['rejected', 'expired']) ? 'text-[var(--color-red)]' : 'text-[var(--color-steel)]')) }}">
                {{ ucfirst($quote->status) }}
            </dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Subtotal</dt>
            <dd class="font-mono text-[var(--color-ink)]">{{ $quote->currency }} {{ number_format($quote->subtotal, 2) }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Tax Amount</dt>
            <dd class="font-mono text-[var(--color-ink)]">{{ $quote->currency }} {{ number_format($quote->tax_amount, 2) }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Discount</dt>
            <dd class="font-mono text-[var(--color-ink)]">{{ $quote->currency }} {{ number_format($quote->discount_amount, 2) }} ({$quote->discount_amount}%)</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Total Amount</dt>
            <dd class="font-mono text-[var(--color-ink)]">{{ $quote->currency }} {{ number_format($quote->total_amount, 2) }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Notes</dt>
            <dd class="text-[var(--color-steel)]">{{ $quote->notes ?: '-' }}</dd>
        </dl>
    </div>

    <div>
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4 mt-6">Related</h2>
        <dl class="space-y-2">
            <dt class="text-sm font-medium text-[var(--color-steel)]">Converted to Orders</dt>
            <dd class="text-[var(--color-steel)]">{{ $quote->orders->count() }} {{ $quote->orders->count() > 1 ? 'orders' : 'order' }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Quote Lines</dt>
            <dd class="text-[var(--color-steel)]">{{ count($quote->lines) }} line items</dd>
        </dl>
    </div>
</div>
@endsection