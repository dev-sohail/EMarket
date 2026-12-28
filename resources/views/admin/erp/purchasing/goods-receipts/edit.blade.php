@extends('layouts.admin')

@section('title', 'Edit Goods Receipt')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Edit Goods Receipt</h1>
        <p class="text-[var(--color-steel)] mt-1">{{ $goodsReceipt->grn_number }}</p>
    </div>
    <a href="{{ route('admin.erp.purchasing.goods-receipts.show', $goodsReceipt) }}"
       class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Back to Details
    </a>
</div>

<form method="POST" action="{{ route('admin.erp.purchasing.goods-receipts.update', $goodsReceipt) }}" class="space-y-6">
    @csrf
    @method('PUT')

    <div class="bg-white rounded-xl border border-[var(--color-line)] p-6">
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Goods Receipt Details</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Purchase Order</label>
                <select name="po_id" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    @foreach($purchaseOrders as $po)
                        <option value="{{ $po->_id }}" {{ $goodsReceipt->po_id == $po->_id ? 'selected' : '' }}>
                            {{ $po->po_number }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">GRN Number <span class="text-[var(--color-red)]">*</span></label>
                <input type="text" name="grn_number" value="{{ $goodsReceipt->grn_number }}" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Status <span class="text-[var(--color-red)]">*</span></label>
                <select name="status" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    <option value="pending" {{ $goodsReceipt->status == 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="received" {{ $goodsReceipt->status == 'received' ? 'selected' : '' }}>Received</option>
                    <option value="partial" {{ $goodsReceipt->status == 'partial' ? 'selected' : '' }}>Partial</option>
                    <option value="cancelled" {{ $goodsReceipt->status == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Received Date <span class="text-[var(--color-red)]">*</span></label>
                <input type="date" name="received_date" value="{{ $goodsReceipt->received_date?->format('Y-m-d') }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mt-4">
            <div class="lg:col-span-4">
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Notes</label>
                <textarea name="notes" rows="2" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">{{ $goodsReceipt->notes }}</textarea>
            </div>
        </div>
    </div>

    <div class="flex justify-end gap-3 pt-4 border-t border-[var(--color-line)]">
        <a href="{{ route('admin.erp.purchasing.goods-receipts.show', $goodsReceipt) }}" class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-6 py-2.5 rounded-lg font-medium transition-colors">Cancel</a>
        <button type="submit" class="bg-[var(--color-red)] hover:bg-[var(--color-red)]/90 text-white px-6 py-2.5 rounded-lg font-medium transition-colors flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            Update Goods Receipt
        </button>
    </div>
</form>

@endsection
