@extends('layouts.admin')

@section('title', 'Sales Order')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Sales Order</h1>
        <p class="text-[var(--color-steel)] mt-1">{{ $order->order_number }}</p>
    </div>
    <a href="{{ route('admin.erp.sales.orders.edit', $order) }}"
       class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Edit
    </a>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    <div>
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Order Information</h2>
        <dl class="space-y-2">
            <dt class="text-sm font-medium text-[var(--color-steel)]">Order Number</dt>
            <dd class="font-mono text-[var(--color-ink)]">{{ $order->order_number }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Customer</dt>
            <dd class="text-[var(--color-steel)]">{{ $order->customer->name ?? 'N/A' }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Status</dt>
            <dd class="{{ in_array($order->status, ['completed', 'paid']) ? 'text-[var(--color-sale)]' : (in_array($order->status, ['cancelled']) ? 'text-[var(--color-red)]' : 'text-[var(--color-amber-light)]') }}">
                {{ ucfirst(str_replace('_', ' ', $order->status)) }}
            </dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Order Date</dt>
            <dd class="text-[var(--color-steel)]">{{ $order->order_date?->format('d/m/Y') }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Required Date</dt>
            <dd class="text-[var(--color-steel)]">{{ $order->required_date?->format('d/m/Y') ?? 'N/A' }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Channel</dt>
            <dd class="text-[var(--color-steel)]">{{ ucfirst($order->channel) }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Currency</dt>
            <dd class="font-mono text-[var(--color-ink)]">{{ $order->currency }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Grand Total</dt>
            <dd class="font-mono text-[var(--color-ink)]">{{ $order->currency }} {{ number_format($order->grand_total, 2) }}</dd>
        </dl>
    </div>

    <div>
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4 mt-6">Related Records</h2>
        <dl class="space-y-2">
            <dt class="text-sm font-medium text-[var(--color-steel)]">Quote</dt>
            <dd class="text-[var(--color-steel)]">
                @if($order->quote)
                    <a href="{{ route('admin.erp.sales.quotes.show', $order->quote) }}"
                       class="hover:text-[var(--color-ink)]">
                        {{ $order->quote->quote_number }}
                    </a>
                @else
                    None
                @endif
            </dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Invoice</dt>
            <dd class="text-[var(--color-steel)]">
                @if($order->invoices->count())
                    @foreach($order->invoices as $invoice)
                        <a href="{{ route('admin.erp.sales.invoices.show', $invoice) }}"
                           class="hover:text-[var(--color-ink)]">
                            {{ $invoice->invoice_number }}
                        </a>
                    @endforeach
                @else
                    None
                @endif
            </dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Delivery Notes</dt>
            <dd class="text-[var(--color-steel)]">
                @foreach($order->deliveryNotes as $dn)
                    <a href="{{ route('admin.erp.sales.delivery-notes.show', $dn) }}"
                       class="hover:text-[var(--color-ink)]">
                        {{ $dn->dn_number }}
                    </a>
                @endforeach
            </dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Order Items</dt>
            <dd class="text-[var(--color-steel)]">{{ $order->items->count() }} {{ $order->items->count() > 1 ? 'items' : 'item' }}</dd>
        </dl>
    </div>
</div>

@endsection
