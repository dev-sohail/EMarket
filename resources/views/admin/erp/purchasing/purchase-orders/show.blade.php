@extends('layouts.admin')

@section('title', $purchaseOrder->po_number)

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">{{ $purchaseOrder->po_number }}</h1>
        <p class="text-[var(--color-steel)] mt-1">Purchase Order Details</p>
    </div>
    <div class="flex items-center gap-2">
        @if(in_array($purchaseOrder->status, ['draft', 'sent']))
            <a href="{{ route('admin.erp.purchasing.purchase-orders.edit', $purchaseOrder) }}"
               class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors">
                Edit
            </a>
        @endif
        @if($purchaseOrder->status === 'draft')
            <form method="POST" action="{{ route('admin.erp.purchasing.purchase-orders.send', $purchaseOrder) }}" class="inline">
                @csrf
                <button type="submit" class="bg-[var(--color-blue)] hover:bg-[var(--color-blue)] text-white px-4 py-2 rounded-lg font-medium transition-colors"
                        onclick="return confirm('Send this purchase order to supplier?')">
                    Send
                </button>
            </form>
        @endif
        @if($purchaseOrder->status === 'draft')
            <form method="POST" action="{{ route('admin.erp.purchasing.purchase-orders.approve', $purchaseOrder) }}" class="inline">
                @csrf
                <button type="submit" class="bg-[var(--color-amber)] hover:bg-[var(--color-amber)] text-white px-4 py-2 rounded-lg font-medium transition-colors"
                        onclick="return confirm('Approve this purchase order?')">
                    Approve
                </button>
            </form>
        @endif
        @if(in_array($purchaseOrder->status, ['confirmed', 'partial_received']))
            <a href="{{ route('admin.erp.purchasing.goods-receipts.create', ['po_id' => $purchaseOrder->_id]) }}"
               class="bg-[var(--color-sale)] hover:bg-[var(--color-sale)] text-white px-4 py-2 rounded-lg font-medium transition-colors">
                Create GRN
            </a>
        @endif
        @if(in_array($purchaseOrder->status, ['partial_received', 'received']))
            <a href="{{ route('admin.erp.purchasing.bills.create', ['po_id' => $purchaseOrder->_id]) }}"
               class="bg-[var(--color-purple)] hover:bg-[var(--color-purple)] text-white px-4 py-2 rounded-lg font-medium transition-colors">
                Create Bill
            </a>
        @endif
        <a href="{{ route('admin.erp.purchasing.purchase-orders.index') }}"
           class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors">
            Back to List
        </a>
    </div>
</div>

{{-- Status Badge --}}
<div class="mb-6">
    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium
        @php
            $colors = [
                'draft' => 'bg-[var(--color-paper-dim)] text-[var(--color-steel)]',
                'sent' => 'bg-[var(--color-blue)]/30 text-[var(--color-blue-light)]',
                'confirmed' => 'bg-[var(--color-amber)]/30 text-[var(--color-amber-light)]',
                'partial_received' => 'bg-[var(--color-red)]/30 text-[var(--color-red)]',
                'received' => 'bg-[var(--color-sale)]/30 text-[var(--color-sale)]',
                'cancelled' => 'bg-[var(--color-red)]/30 text-[var(--color-red)]',
            ];
        @endphp
        {{ $colors[$purchaseOrder->status] ?? 'bg-[var(--color-paper-dim)] text-[var(--color-steel)]' }}">
        {{ ucfirst(str_replace('_', ' ', $purchaseOrder->status)) }}
    </span>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Main Info --}}
    <div class="lg:col-span-2 space-y-6">
        {{-- Header Details --}}
        <div class="bg-white rounded-xl border border-[var(--color-line)] p-6">
            <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Header Details</h2>
            <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <dt class="text-sm text-[var(--color-steel)]">PO Number</dt>
                    <dd class="font-mono text-[var(--color-ink)] text-lg">{{ $purchaseOrder->po_number }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-[var(--color-steel)]">Supplier</dt>
                    <dd class="text-[var(--color-ink)]">
                        <a href="{{ route('admin.erp.purchasing.suppliers.show', $purchaseOrder->supplier) }}" class="hover:text-[var(--color-ink)]">
                            {{ $purchaseOrder->supplier->name ?? 'N/A' }}
                        </a>
                        <div class="text-sm text-[var(--color-steel)]">{{ $purchaseOrder->supplier->code }}</div>
                    </dd>
                </div>
                <div>
                    <dt class="text-sm text-[var(--color-steel)]">Company</dt>
                    <dd class="text-[var(--color-ink)]">{{ $purchaseOrder->company->name ?? 'N/A' }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-[var(--color-steel)]">Order Date</dt>
                    <dd class="text-[var(--color-ink)]">{{ $purchaseOrder->order_date?->format('d/m/Y') }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-[var(--color-steel)]">Expected Date</dt>
                    <dd class="text-[var(--color-ink)]">{{ $purchaseOrder->expected_date?->format('d/m/Y') ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-[var(--color-steel)]">Currency</dt>
                    <dd class="text-[var(--color-ink)]">{{ $purchaseOrder->currency ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-[var(--color-steel)]">Exchange Rate</dt>
                    <dd class="font-mono text-[var(--color-ink)]">{{ number_format($purchaseOrder->exchange_rate ?? 1, 6) }}</dd>
                </div>
                <div class="md:col-span-2">
                    <dt class="text-sm text-[var(--color-steel)]">Terms &amp; Conditions</dt>
                    <dd class="text-[var(--color-ink)]">{{ json_decode($purchaseOrder->terms_conditions) ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-[var(--color-steel)]">Created At</dt>
                    <dd class="text-[var(--color-ink)]">{{ $purchaseOrder->created_at?->format('d/m/Y H:i') }}</dd>
                </div>
            </dl>
        </div>

        {{-- Line Items --}}
        <div class="bg-white rounded-xl border border-[var(--color-line)] p-6">
            <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Line Items</h2>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-[var(--color-paper-dim)] border-b border-[var(--color-line)]">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">#</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Product</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Qty</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Unit Price</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Disc %</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Tax %</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Line Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--color-line)]">
                        @foreach($purchaseOrder->lines as $i => $line)
                            <tr>
                                <td class="px-4 py-3 text-[var(--color-steel)]">{{ $i + 1 }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-[var(--color-ink)]">{{ $line->product->name ?? 'N/A' }}</div>
                                    <div class="text-sm text-[var(--color-steel)]">{{ $line->product->sku ?? '' }}</div>
                                </td>
                                <td class="px-4 py-3 font-mono text-[var(--color-ink)] text-right">{{ number_format($line->qty_ordered, 2) }}</td>
                                <td class="px-4 py-3 font-mono text-[var(--color-ink)] text-right">{{ $purchaseOrder->currency ?? '' }} {{ number_format($line->unit_price, 2) }}</td>
                                <td class="px-4 py-3 font-mono text-[var(--color-ink)] text-right">{{ number_format($line->discount_percent, 2) }}%</td>
                                <td class="px-4 py-3 font-mono text-[var(--color-ink)] text-right">{{ number_format($line->tax_rate * 100, 2) }}%</td>
                                <td class="px-4 py-3 font-mono text-[var(--color-ink)] text-right font-medium">{{ $purchaseOrder->currency ?? '' }} {{ number_format($line->line_total, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-[var(--color-paper-dim)] border-t border-[var(--color-line)]">
                        <tr>
                            <td colspan="6" class="px-4 py-3 text-right font-semibold text-[var(--color-ink)]">Subtotal</td>
                            <td class="px-4 py-3 font-mono text-[var(--color-ink)] text-right">{{ $purchaseOrder->currency }} {{ number_format($purchaseOrder->subtotal, 2) }}</td>
                        </tr>
                        <tr>
                            <td colspan="6" class="px-4 py-3 text-right font-semibold text-[var(--color-ink)]">Discount</td>
                            <td class="px-4 py-3 font-mono text-[var(--color-ink)] text-right">- {{ $purchaseOrder->currency }} {{ number_format($purchaseOrder->discount_amount, 2) }}</td>
                        </tr>
                        <tr>
                            <td colspan="6" class="px-4 py-3 text-right font-semibold text-[var(--color-ink)]">Tax</td>
                            <td class="px-4 py-3 font-mono text-[var(--color-ink)] text-right">{{ $purchaseOrder->currency }} {{ number_format($purchaseOrder->tax_amount, 2) }}</td>
                        </tr>
                        <tr class="text-lg">
                            <td colspan="6" class="px-4 py-3 text-right font-bold text-[var(--color-ink)]">Total</td>
                            <td class="px-4 py-3 font-mono text-[var(--color-ink)] text-right font-bold">{{ $purchaseOrder->currency }} {{ number_format($purchaseOrder->total_amount, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- Related Documents --}}
        @if($purchaseOrder->goodsReceipts->count() > 0 || $purchaseOrder->bills->count() > 0)
            <div class="bg-white rounded-xl border border-[var(--color-line)] p-6">
                <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Related Documents</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    @if($purchaseOrder->goodsReceipts->count() > 0)
                        <div>
                            <h3 class="font-medium text-[var(--color-ink)] mb-3">Goods Receipts ({{ $purchaseOrder->goodsReceipts->count() }})</h3>
                            <ul class="space-y-2">
                                @foreach($purchaseOrder->goodsReceipts as $grn)
                                    <li class="flex items-center justify-between p-3 bg-[var(--color-paper-dim)] rounded-lg">
                                        <a href="{{ route('admin.erp.purchasing.goods-receipts.show', $grn) }}" class="text-[var(--color-ink)] hover:underline">
                                            {{ $grn->grn_number }}
                                        </a>
                                        <span class="text-sm text-[var(--color-steel)]">{{ $grn->received_date?->format('d/m/Y') }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    @if($purchaseOrder->bills->count() > 0)
                        <div>
                            <h3 class="font-medium text-[var(--color-ink)] mb-3">Bills ({{ $purchaseOrder->bills->count() }})</h3>
                            <ul class="space-y-2">
                                @foreach($purchaseOrder->bills as $bill)
                                    <li class="flex items-center justify-between p-3 bg-[var(--color-paper-dim)] rounded-lg">
                                        <a href="{{ route('admin.erp.purchasing.bills.show', $bill) }}" class="text-[var(--color-ink)] hover:underline">
                                            {{ $bill->bill_number }}
                                        </a>
                                        <span class="text-sm text-[var(--color-steel)]">{{ $bill->bill_date?->format('d/m/Y') }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </div>

    {{-- Sidebar --}}
    <div class="space-y-6">
        {{-- Totals Card --}}
        <div class="bg-white rounded-xl border border-[var(--color-line)] p-6">
            <h3 class="font-semibold text-[var(--color-ink)] mb-4">Totals</h3>
            <dl class="space-y-3">
                <div class="flex justify-between">
                    <dt class="text-[var(--color-steel)]">Subtotal</dt>
                    <dd class="font-mono text-[var(--color-ink)]">{{ $purchaseOrder->currency }} {{ number_format($purchaseOrder->subtotal, 2) }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-[var(--color-steel)]">Discount</dt>
                    <dd class="font-mono text-[var(--color-ink)]">- {{ $purchaseOrder->currency }} {{ number_format($purchaseOrder->discount_amount, 2) }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-[var(--color-steel)]">Tax</dt>
                    <dd class="font-mono text-[var(--color-ink)]">{{ $purchaseOrder->currency }} {{ number_format($purchaseOrder->tax_amount, 2) }}</dd>
                </div>
                <div class="flex justify-between border-t border-[var(--color-line)] pt-3">
                    <dt class="font-semibold text-[var(--color-ink)]">Total</dt>
                    <dd class="font-mono text-[var(--color-ink)] font-semibold">{{ $purchaseOrder->currency }} {{ number_format($purchaseOrder->total_amount, 2) }}</dd>
                </div>
            </dl>
        </div>

        {{-- Quick Actions --}}
        <div class="bg-white rounded-xl border border-[var(--color-line)] p-6">
            <h3 class="font-semibold text-[var(--color-ink)] mb-4">Quick Actions</h3>
            <div class="space-y-2">
                @if($purchaseOrder->status === 'draft')
                    <form method="POST" action="{{ route('admin.erp.purchasing.purchase-orders.send', $purchaseOrder) }}" class="inline">
                        @csrf
                        <button type="submit" class="w-full bg-[var(--color-blue)] hover:bg-[var(--color-blue)] text-white px-4 py-2 rounded-lg font-medium transition-colors text-left"
                                onclick="return confirm('Send this purchase order to supplier?')">
                            Send to Supplier
                        </button>
                    </form>
                    <form method="POST" action="{{ route('admin.erp.purchasing.purchase-orders.approve', $purchaseOrder) }}" class="inline">
                        @csrf
                        <button type="submit" class="w-full bg-[var(--color-amber)] hover:bg-[var(--color-amber)] text-white px-4 py-2 rounded-lg font-medium transition-colors text-left"
                                onclick="return confirm('Approve this purchase order?')">
                            Approve
                        </button>
                    </form>
                    <form method="POST" action="{{ route('admin.erp.purchasing.purchase-orders.cancel', $purchaseOrder) }}" class="inline">
                        @csrf
                        <button type="submit" class="w-full bg-[var(--color-red)] hover:bg-[var(--color-red)] text-white px-4 py-2 rounded-lg font-medium transition-colors text-left"
                                onclick="return confirm('Cancel this purchase order?')">
                            Cancel
                        </button>
                    </form>
                @endif
                @if(in_array($purchaseOrder->status, ['confirmed', 'partial_received']))
                    <a href="{{ route('admin.erp.purchasing.goods-receipts.create', ['po_id' => $purchaseOrder->_id]) }}"
                       class="w-full bg-[var(--color-sale)] hover:bg-[var(--color-sale)] text-white px-4 py-2 rounded-lg font-medium transition-colors text-center block">
                        Create Goods Receipt
                    </a>
                @endif
                @if(in_array($purchaseOrder->status, ['partial_received', 'received']))
                    <a href="{{ route('admin.erp.purchasing.bills.create', ['po_id' => $purchaseOrder->_id]) }}"
                       class="w-full bg-[var(--color-purple)] hover:bg-[var(--color-purple)] text-white px-4 py-2 rounded-lg font-medium transition-colors text-center block">
                        Create Bill
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection