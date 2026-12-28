@extends('layouts.admin')

@section('title', 'Invoice Details')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Invoice Details</h1>
        <p class="text-[var(--color-steel)] mt-1">{{ $invoice->invoice_number }}</p>
    </div>
    <div class="flex items-center gap-3">
        <a href="{{ route('admin.erp.sales.invoices.index') }}"
           class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Back to List
        </a>
        @if(in_array($invoice->status, ['draft', 'sent']))
            <a href="{{ route('admin.erp.sales.invoices.edit', $invoice) }}"
               class="bg-[var(--color-ink)] hover:bg-[var(--color-ink-soft)] text-white px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5M18.49 4.49l-3.53 3.53M12 12l-3.53 3.53M15 9l3.53 3.53M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                Edit
            </a>
        @endif
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-xl border border-[var(--color-line)] p-6">
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Invoice Information</h2>
        <dl class="space-y-3">
            <div>
                <dt class="text-sm font-medium text-[var(--color-steel)]">Invoice Number</dt>
                <dd class="font-mono text-[var(--color-ink)]">{{ $invoice->invoice_number }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-[var(--color-steel)]">Customer</dt>
                <dd class="text-[var(--color-ink)]">{{ $invoice->customer->name ?? 'N/A' }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-[var(--color-steel)]">Issued At</dt>
                <dd class="text-[var(--color-ink)]">{{ $invoice->issued_at?->format('d/m/Y') }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-[var(--color-steel)]">Due At</dt>
                <dd class="text-[var(--color-ink)]">{{ $invoice->due_at?->format('d/m/Y') ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-[var(--color-steel)]">Status</dt>
                <dd>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                        {{ $invoice->status === 'paid' ? 'bg-[var(--color-sale)]/30 text-[var(--color-sale)]' : 'bg-[var(--color-amber-light)]/30 text-[var(--color-amber)]' }}">
                        {{ ucfirst(str_replace('_', ' ', $invoice->status)) }}
                    </span>
                </dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-[var(--color-steel)]">Payment Status</dt>
                <dd class="text-[var(--color-ink)]">{{ ucfirst($invoice->payment_status ?? 'unpaid') }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-[var(--color-steel)]">Payment Method</dt>
                <dd class="text-[var(--color-ink)]">{{ $invoice->payment_method ?? '-' }}</dd>
            </div>
        </dl>
    </div>

    <div class="bg-white rounded-xl border border-[var(--color-line)] p-6">
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Amounts</h2>
        <dl class="space-y-3">
            <div>
                <dt class="text-sm font-medium text-[var(--color-steel)]">Subtotal</dt>
                <dd class="font-mono text-[var(--color-ink)]">Rs. {{ number_format($invoice->subtotal, 2) }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-[var(--color-steel)]">Discount</dt>
                <dd class="font-mono text-[var(--color-ink)]">Rs. {{ number_format($invoice->discount, 2) }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-[var(--color-steel)]">Tax</dt>
                <dd class="font-mono text-[var(--color-ink)]">Rs. {{ number_format($invoice->tax, 2) }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-[var(--color-steel)]">Shipping</dt>
                <dd class="font-mono text-[var(--color-ink)]">Rs. {{ number_format($invoice->shipping_cost, 2) }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-[var(--color-steel)]">Additional Charges</dt>
                <dd class="font-mono text-[var(--color-ink)]">Rs. {{ number_format($invoice->additional_charges, 2) }}</dd>
            </div>
            <div class="pt-2 border-t border-[var(--color-line)]">
                <dt class="text-sm font-semibold text-[var(--color-ink)]">Grand Total</dt>
                <dd class="font-mono font-semibold text-[var(--color-ink)]">Rs. {{ number_format($invoice->grand_total, 2) }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-[var(--color-steel)]">Balance</dt>
                <dd class="font-mono {{ $invoice->balance_amount > 0 ? 'text-[var(--color-red)]' : 'text-[var(--color-sale)]' }}">Rs. {{ number_format($invoice->balance_amount, 2) }}</dd>
            </div>
        </dl>
    </div>

    <div class="bg-white rounded-xl border border-[var(--color-line)] p-6">
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Related Records</h2>
        <dl class="space-y-3">
            <div>
                <dt class="text-sm font-medium text-[var(--color-steel)]">Order</dt>
                <dd class="text-[var(--color-ink)]">
                    @if($invoice->order)
                        <a href="{{ route('admin.erp.sales.orders.show', $invoice->order) }}"
                           class="hover:underline">
                            {{ $invoice->order->order_number }}
                        </a>
                    @else
                        N/A
                    @endif
                </dd>
            </div>
        </dl>
    </div>
</div>

<div class="bg-white rounded-xl border border-[var(--color-line)] mt-6 overflow-hidden">
    <div class="px-6 py-4 border-b border-[var(--color-line)]">
        <h2 class="text-lg font-semibold text-[var(--color-ink)]">Line Items</h2>
    </div>
    @if($invoice->lines->isEmpty())
        <div class="p-8 text-center text-[var(--color-steel)]">No line items.</div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-[var(--color-paper-dim)] border-b border-[var(--color-line)]">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">#</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Qty</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Unit Price</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Discount %</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Tax %</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Line Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--color-line)]">
                    @foreach($invoice->lines as $i => $line)
                        <tr class="hover:bg-[var(--color-paper-dim)] transition-colors">
                            <td class="px-4 py-3 text-[var(--color-steel)]">{{ $i + 1 }}</td>
                            <td class="px-4 py-3 font-mono text-[var(--color-ink)] text-right">{{ $line->qty }}</td>
                            <td class="px-4 py-3 font-mono text-[var(--color-ink)] text-right">{{ number_format($line->unit_price, 2) }}</td>
                            <td class="px-4 py-3 font-mono text-[var(--color-steel)] text-right">{{ $line->discount_percent }}%</td>
                            <td class="px-4 py-3 font-mono text-[var(--color-steel)] text-right">{{ $line->tax_rate }}%</td>
                            <td class="px-4 py-3 font-mono text-[var(--color-ink)] text-right">{{ number_format($line->line_total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

@endsection