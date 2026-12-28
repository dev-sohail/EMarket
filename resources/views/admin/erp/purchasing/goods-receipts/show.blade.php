@extends('layouts.admin')

@section('title', $goodsReceipt->grn_number)

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">{{ $goodsReceipt->grn_number }}</h1>
        <p class="text-[var(--color-steel)] mt-1">Goods Receipt Details</p>
    </div>
    <div class="flex items-center gap-2">
        @if(in_array($goodsReceipt->status, ['draft', 'partial']))
            <a href="{{ route('admin.erp.purchasing.goods-receipts.edit', $goodsReceipt) }}"
               class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors">
                Edit
            </a>
        @endif
        <a href="{{ route('admin.erp.purchasing.goods-receipts.index') }}"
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
                'partial' => 'bg-[var(--color-red)]/30 text-[var(--color-red)]',
                'completed' => 'bg-[var(--color-sale)]/30 text-[var(--color-sale)]',
                'cancelled' => 'bg-[var(--color-red)]/30 text-[var(--color-red)]',
            ];
        @endphp
        {{ $colors[$goodsReceipt->status] ?? 'bg-[var(--color-paper-dim)] text-[var(--color-steel)]' }}">
        {{ ucfirst($goodsReceipt->status) }}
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
                    <dt class="text-sm text-[var(--color-steel)]">GRN Number</dt>
                    <dd class="font-mono text-[var(--color-ink)] text-lg">{{ $goodsReceipt->grn_number }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-[var(--color-steel)]">Purchase Order</dt>
                    <dd class="text-[var(--color-ink)]">
                        <a href="{{ route('admin.erp.purchasing.purchase-orders.show', $goodsReceipt->purchaseOrder) }}" class="hover:text-[var(--color-ink)]">
                            {{ $goodsReceipt->purchaseOrder->po_number ?? 'N/A' }}
                        </a>
                    </dd>
                </div>
                <div>
                    <dt class="text-sm text-[var(--color-steel)]">Supplier</dt>
                    <dd class="text-[var(--color-ink)]">
                        <a href="{{ route('admin.erp.purchasing.suppliers.show', $goodsReceipt->purchaseOrder->supplier) }}" class="hover:text-[var(--color-ink)]">
                            {{ $goodsReceipt->purchaseOrder->supplier->name ?? 'N/A' }}
                        </a>
                    </dd>
                </div>
                <div>
                    <dt class="text-sm text-[var(--color-steel)]">Location</dt>
                    <dd class="text-[var(--color-ink)]">{{ $goodsReceipt->location->name ?? 'N/A' }} ({{ $goodsReceipt->location->code ?? '' }})</dd>
                </div>
                <div>
                    <dt class="text-sm text-[var(--color-steel)]">Company</dt>
                    <dd class="text-[var(--color-ink)]">{{ $goodsReceipt->company->name ?? 'N/A' }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-[var(--color-steel)]">Received Date</dt>
                    <dd class="text-[var(--color-ink)]">{{ $goodsReceipt->received_date?->format('d/m/Y') }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-[var(--color-steel)]">Received By</dt>
                    <dd class="text-[var(--color-ink)]">{{ $goodsReceipt->receivedBy->name ?? 'N/A' }}</dd>
                </div>
                <div class="md:col-span-2">
                    <dt class="text-sm text-[var(--color-steel)]">Notes</dt>
                    <dd class="text-[var(--color-ink)]">{{ $goodsReceipt->notes ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-[var(--color-steel)]">Created At</dt>
                    <dd class="text-[var(--color-ink)]">{{ $goodsReceipt->created_at?->format('d/m/Y H:i') }}</dd>
                </div>
            </dl>
        </div>

        {{-- Line Items --}}
        <div class="bg-white rounded-xl border border-[var(--color-line)] p-6">
            <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Received Items</h2>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-[var(--color-paper-dim)] border-b border-[var(--color-line)]">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">#</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Product</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Ordered</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Received</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Unit Price</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Batch Number</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Expiry Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--color-line)]">
                        @foreach($goodsReceipt->lines as $index => $line)
                            <tr>
                                <td class="px-4 py-3 text-[var(--color-steel)]">{{ $index + 1 }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-[var(--color-ink)]">{{ $line->product->name ?? $line->poLine?->product?->name ?? 'N/A' }}</div>
                                    <div class="text-sm text-[var(--color-steel)]">{{ $line->product->sku ?? $line->poLine?->product?->sku ?? '' }}</div>
                                </td>
                                <td class="px-4 py-3 font-mono text-[var(--color-ink)] text-right">{{ number_format($line->poLine?->qty_ordered ?? 0, 2) }}</td>
                                <td class="px-4 py-3 font-mono text-[var(--color-ink)] text-right font-medium">{{ number_format($line->qty_received, 2) }}</td>
                                <td class="px-4 py-3 font-mono text-[var(--color-ink)] text-right">{{ $goodsReceipt->purchaseOrder->currency }} {{ number_format($line->unit_cost, 2) }}</td>
                                <td class="px-4 py-3 font-mono text-[var(--color-ink)]">{{ $line->batch->batch_number ?? '-' }}</td>
                                <td class="px-4 py-3 text-[var(--color-ink)]">{{ $line->batch->expiry_date?->format('d/m/Y') ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Related Bills --}}
        @if($goodsReceipt->purchaseOrder->bills->count() > 0)
            <div class="bg-white rounded-xl border border-[var(--color-line)] p-6">
                <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Related Bills</h2>
                <ul class="space-y-2">
                    @foreach($goodsReceipt->purchaseOrder->bills as $bill)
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

    {{-- Sidebar --}}
    <div class="space-y-6">
        {{-- Quick Actions --}}
        <div class="bg-white rounded-xl border border-[var(--color-line)] p-6">
            <h3 class="font-semibold text-[var(--color-ink)] mb-4">Quick Actions</h3>
            <div class="space-y-2">
                @if(in_array($goodsReceipt->status, ['draft', 'partial']))
                    <a href="{{ route('admin.erp.purchasing.bills.create', ['po_id' => $goodsReceipt->purchaseOrder->_id]) }}"
                       class="w-full bg-[var(--color-purple)] hover:bg-[var(--color-purple)] text-white px-4 py-2 rounded-lg font-medium transition-colors text-center block">
                        Create Bill
                    </a>
                @endif
            </div>
        </div>

        {{-- Batch Info --}}
        @if($goodsReceipt->lines->contains(fn ($line) => $line->batch))
            <div class="bg-white rounded-xl border border-[var(--color-line)] p-6">
                <h3 class="font-semibold text-[var(--color-ink)] mb-4">Batch Information</h3>
                <ul class="space-y-2">
                    @foreach($goodsReceipt->lines as $line)
                        @if($line->batch)
                            <li class="p-3 bg-[var(--color-paper-dim)] rounded-lg">
                                <div class="font-medium text-[var(--color-ink)]">{{ $line->product->name ?? $line->poLine?->product?->name ?? 'N/A' }}</div>
                                <div class="text-sm text-[var(--color-steel)]">Qty: {{ number_format($line->qty_received, 2) }}</div>
                                @if($line->batch->batch_number)
                                    <div class="text-sm text-[var(--color-steel)]">Batch: {{ $line->batch->batch_number }}</div>
                                @endif
                                @if($line->batch->expiry_date)
                                    <div class="text-sm text-[var(--color-steel)]">Expiry: {{ $line->batch->expiry_date->format('d/m/Y') }}</div>
                                @endif
                            </li>
                        @endif
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</div>
@endsection