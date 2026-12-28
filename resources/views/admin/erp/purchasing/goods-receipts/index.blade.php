@extends('layouts.admin')

@section('title', 'Goods Receipts')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Goods Receipts</h1>
        <p class="text-[var(--color-steel)] mt-1">Manage goods receipts for purchase orders</p>
    </div>
    <a href="{{ route('admin.erp.purchasing.goods-receipts.create') }}"
       class="bg-[var(--color-red)] hover:bg-[var(--color-red)]/90 text-white px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        New Goods Receipt
    </a>
</div>

{{-- Filters --}}
<div class="bg-white rounded-xl border border-[var(--color-line)] p-4 mb-6">
    <form method="GET" class="flex flex-wrap gap-4">
        <div class="flex-1 min-w-[200px]">
            <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Supplier</label>
            <select name="supplier_id" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                <option value="">All Suppliers</option>
                @foreach($suppliers as $supplier)
                    <option value="{{ $supplier->_id }}" {{ request('supplier_id') == $supplier->_id ? 'selected' : '' }}>
                        {{ $supplier->name }} ({{ $supplier->code }})
                    </option>
                @endforeach
            </select>
        </div>
        <div class="flex-1 min-w-[150px]">
            <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Status</label>
            <select name="status" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                <option value="">All Statuses</option>
                @foreach($statuses as $status)
                    <option value="{{ $status }}" {{ request('status') == $status ? 'selected' : '' }}>
                        {{ ucfirst($status) }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="flex-1 min-w-[150px]">
            <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Date From</label>
            <input type="date" name="date_from" value="{{ request('date_from') }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
        </div>
        <div class="flex-1 min-w-[150px]">
            <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Date To</label>
            <input type="date" name="date_to" value="{{ request('date_to') }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="bg-[var(--color-red)] hover:bg-[var(--color-red)]/90 text-white px-4 py-2 rounded-lg font-medium transition-colors">
                Filter
            </button>
            <a href="{{ route('admin.erp.purchasing.goods-receipts.index') }}" class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors">
                Clear
            </a>
        </div>
    </form>
</div>

{{-- Goods Receipts Table --}}
<div class="bg-white rounded-xl border border-[var(--color-line)] overflow-hidden">
    @if($goodsReceipts->isEmpty())
        <div class="p-12 text-center">
            <svg class="w-16 h-16 mx-auto text-[var(--color-gray)] mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
            </svg>
            <h3 class="text-lg font-medium text-[var(--color-ink)] mb-1">No Goods Receipts</h3>
            <p class="text-[var(--color-steel)] mb-4">Create a goods receipt when receiving items from suppliers.</p>
            <a href="{{ route('admin.erp.purchasing.goods-receipts.create') }}" class="inline-flex items-center gap-2 bg-[var(--color-red)] hover:bg-[var(--color-red)]/90 text-white px-4 py-2 rounded-lg font-medium transition-colors">
                Create Goods Receipt
            </a>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-[var(--color-paper-dim)] border-b border-[var(--color-line)]">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">GRN Number</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">PO Number</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Supplier</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Receipt Date</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Status</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--color-line)]">
                    @foreach($goodsReceipts as $grn)
                        <tr class="hover:bg-[var(--color-paper-dim)] transition-colors">
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.erp.purchasing.goods-receipts.show', $grn) }}" class="font-mono text-[var(--color-ink)] hover:underline">
                                    {{ $grn->grn_number }}
                                </a>
                            </td>
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.erp.purchasing.purchase-orders.show', $grn->purchaseOrder) }}" class="text-[var(--color-ink)] hover:underline">
                                    {{ $grn->purchaseOrder->po_number ?? 'N/A' }}
                                </a>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-[var(--color-ink)]">{{ $grn->purchaseOrder->supplier->name ?? 'N/A' }}</div>
                                <div class="text-sm text-[var(--color-steel)]">{{ $grn->purchaseOrder->supplier->code ?? '' }}</div>
                            </td>
                            <td class="px-4 py-3 text-[var(--color-steel)]">{{ $grn->received_date?->format('d/m/Y') }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                    @php
                                        $colors = [
                                            'draft' => 'bg-[var(--color-paper-dim)] text-[var(--color-steel)]',
                                            'partial' => 'bg-[var(--color-red)]/30 text-[var(--color-red)]',
                                            'completed' => 'bg-[var(--color-sale)]/30 text-[var(--color-sale)]',
                                            'cancelled' => 'bg-[var(--color-red)]/30 text-[var(--color-red)]',
                                        ];
                                    @endphp
                                    {{ $colors[$grn->status] ?? 'bg-[var(--color-paper-dim)] text-[var(--color-steel)]' }}">
                                    {{ ucfirst($grn->status) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('admin.erp.purchasing.goods-receipts.show', $grn) }}"
                                   class="text-[var(--color-steel)] hover:text-[var(--color-ink)] transition-colors"
                                   title="View">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                </a>
                                @if(in_array($grn->status, ['draft', 'partial']))
                                    <a href="{{ route('admin.erp.purchasing.goods-receipts.edit', $grn) }}"
                                       class="text-[var(--color-steel)] hover:text-[var(--color-ink)] transition-colors"
                                       title="Edit">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5M18.49 4.49l-3.53 3.53M12 12l-3.53 3.53M15 9l3.53 3.53M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="px-4 py-3 border-t border-[var(--color-line)]">
            {{ $goodsReceipts->links() }}
        </div>
    @endif
</div>

@endsection
