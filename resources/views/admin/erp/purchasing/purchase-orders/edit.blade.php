@extends('layouts.admin')

@section('title', 'Edit Purchase Order: ' . $purchaseOrder->po_number)

@section('content')
@php
    $rows = $purchaseOrder->lines->map(fn ($l) => [
        'product_id' => $l->product_id,
        'quantity' => $l->qty_ordered,
        'unit_price' => $l->unit_price,
        'discount_percent' => $l->discount_percent,
        'tax_percent' => $l->tax_rate * 100,
    ])->values();
    if ($rows->isEmpty()) {
        $rows = collect([['product_id' => '', 'quantity' => 1, 'unit_price' => 0, 'discount_percent' => 0, 'tax_percent' => 0]]);
    }
@endphp

<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Edit Purchase Order</h1>
        <p class="text-[var(--color-steel)] mt-1">{{ $purchaseOrder->po_number }}</p>
    </div>
    <a href="{{ route('admin.erp.purchasing.purchase-orders.show', $purchaseOrder) }}"
       class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Back to Details
    </a>
</div>

<form method="POST" action="{{ route('admin.erp.purchasing.purchase-orders.update', $purchaseOrder) }}" class="space-y-6"
      x-data="poLines(@json($rows))">
    @csrf
    @method('PUT')

    <div class="bg-white rounded-xl border border-[var(--color-line)] p-6">
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Header Information</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">PO Number <span class="text-[var(--color-red)]">*</span></label>
                <input type="text" name="po_number" value="{{ old('po_number', $purchaseOrder->po_number) }}" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Company <span class="text-[var(--color-red)]">*</span></label>
                <select name="company_id" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    @foreach($companies as $company)
                        <option value="{{ $company->_id }}" {{ old('company_id', $purchaseOrder->company_id) == $company->_id ? 'selected' : '' }}>{{ $company->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Supplier <span class="text-[var(--color-red)]">*</span></label>
                <select name="supplier_id" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    <option value="">Select Supplier</option>
                    @foreach($suppliers as $supplier)
                        <option value="{{ $supplier->_id }}" {{ old('supplier_id', $purchaseOrder->supplier_id) == $supplier->_id ? 'selected' : '' }}>{{ $supplier->name }} ({{ $supplier->code }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Status</label>
                <select name="status" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    @foreach(['draft','sent','confirmed','partial_received','received','cancelled'] as $st)
                        <option value="{{ $st }}" {{ old('status', $purchaseOrder->status) === $st ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mt-4">
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Order Date <span class="text-[var(--color-red)]">*</span></label>
                <input type="date" name="order_date" value="{{ old('order_date', $purchaseOrder->order_date?->format('Y-m-d')) }}" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Expected Date</label>
                <input type="date" name="expected_date" value="{{ old('expected_date', $purchaseOrder->expected_date?->format('Y-m-d')) }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Currency</label>
                <select name="currency" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    @foreach(['PKR','USD','EUR','GBP'] as $curr)
                        <option value="{{ $curr }}" {{ old('currency', $purchaseOrder->currency) == $curr ? 'selected' : '' }}>{{ $curr }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Exchange Rate</label>
                <input type="number" name="exchange_rate" step="0.000001" min="0.000001" value="{{ old('exchange_rate', $purchaseOrder->exchange_rate) }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
        </div>
        <div class="mt-4">
            <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Terms &amp; Conditions</label>
            <textarea name="terms_conditions" rows="2" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">{{ old('terms_conditions', json_decode($purchaseOrder->terms_conditions)) }}</textarea>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-[var(--color-line)] p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-semibold text-[var(--color-ink)]">Line Items</h2>
            <button type="button" @click="addRow()" class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-3 py-1.5 rounded-lg text-sm font-medium transition-colors">+ Add Line</button>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-[var(--color-steel)] border-b border-[var(--color-line)]">
                    <tr>
                        <th class="text-left py-2 pr-2">Product</th>
                        <th class="text-left py-2 pr-2">Qty</th>
                        <th class="text-left py-2 pr-2">Unit Price</th>
                        <th class="text-left py-2 pr-2">Disc %</th>
                        <th class="text-left py-2 pr-2">Tax %</th>
                        <th class="text-right py-2 pr-2">Line Total</th>
                        <th class="w-10"></th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="(row, idx) in rows" :key="idx">
                        <tr class="border-b border-[var(--color-line)]">
                            <td class="py-2 pr-2">
                                <select :name="'lines[' + idx + '][product_id]'" x-model="row.product_id" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)]">
                                    <option value="">Select Product</option>
                                    @foreach($products as $product)
                                        <option value="{{ $product->_id }}">{{ $product->name }} ({{ $product->sku }})</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="py-2 pr-2"><input type="number" :name="'lines[' + idx + '][quantity]'" x-model.number="row.quantity" step="0.01" min="0.01" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)]"></td>
                            <td class="py-2 pr-2"><input type="number" :name="'lines[' + idx + '][unit_price]'" x-model.number="row.unit_price" step="0.01" min="0" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)]"></td>
                            <td class="py-2 pr-2"><input type="number" :name="'lines[' + idx + '][discount_percent]'" x-model.number="row.discount_percent" step="0.01" min="0" max="100" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)]"></td>
                            <td class="py-2 pr-2"><input type="number" :name="'lines[' + idx + '][tax_percent]'" x-model.number="row.tax_percent" step="0.01" min="0" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)]"></td>
                            <td class="py-2 pr-2 font-mono text-[var(--color-ink)] text-right" x-text="lineTotal(row).toFixed(2)">0.00</td>
                            <td class="py-2 text-right"><button type="button" @click="removeRow(idx)" :disabled="rows.length <= 1" class="text-[var(--color-red)] disabled:opacity-40 text-xs font-medium">Remove</button></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
        <div class="mt-6 flex justify-end">
            <div class="w-full max-w-xs bg-[var(--color-paper-dim)] rounded-lg p-4 border border-[var(--color-line)]">
                <div class="flex justify-between text-[var(--color-steel)] mb-2"><span>Subtotal:</span><span class="font-mono font-medium text-[var(--color-ink)]" x-text="subtotal().toFixed(2)">0.00</span></div>
                <div class="flex justify-between text-[var(--color-steel)] mb-2"><span>Discount:</span><span class="font-mono font-medium text-[var(--color-ink)]" x-text="discount().toFixed(2)">0.00</span></div>
                <div class="flex justify-between text-[var(--color-steel)] mb-2"><span>Tax:</span><span class="font-mono font-medium text-[var(--color-ink)]" x-text="tax().toFixed(2)">0.00</span></div>
                <div class="flex justify-between text-[var(--color-ink)] font-bold text-lg border-t border-[var(--color-line)] pt-2"><span>Total:</span><span class="font-mono text-[var(--color-ink)]" x-text="total().toFixed(2)">0.00</span></div>
            </div>
        </div>
    </div>

    <div class="flex justify-end gap-3 pt-4 border-t border-[var(--color-line)]">
        <a href="{{ route('admin.erp.purchasing.purchase-orders.show', $purchaseOrder) }}" class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-6 py-2.5 rounded-lg font-medium transition-colors">Cancel</a>
        <button type="submit" class="bg-[var(--color-red)] hover:bg-[var(--color-red)]/90 text-white px-6 py-2.5 rounded-lg font-medium transition-colors flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            Update Purchase Order
        </button>
    </div>
</form>

@endsection
@push('scripts')
<script nonce="{{ $cspNonce }}">
document.addEventListener('alpine:init', function () {
    window.Alpine.data('poLines', function (initial) {
        const rows = initial || [{ product_id: '', quantity: 1, unit_price: 0, discount_percent: 0, tax_percent: 0 }];
        return {
            rows: rows,
            lineTotal: function (r) { const s = r.quantity * r.unit_price; const d = s * (r.discount_percent || 0) / 100; const t = (s - d) * (r.tax_percent || 0) / 100; return (s - d) + t; },
            subtotal: function () { return this.rows.reduce(function (a, r) { return a + r.quantity * r.unit_price; }, 0); },
            discount: function () { return this.rows.reduce(function (a, r) { return a + (r.quantity * r.unit_price) * (r.discount_percent || 0) / 100; }, 0); },
            tax: function () { return this.rows.reduce(function (a, r) { const s = r.quantity * r.unit_price; const d = s * (r.discount_percent || 0) / 100; return a + (s - d) * (r.tax_percent || 0) / 100; }, 0); },
            total: function () { return this.subtotal() - this.discount() + this.tax(); },
            addRow: function () { this.rows.push({ product_id: '', quantity: 1, unit_price: 0, discount_percent: 0, tax_percent: 0 }); },
            removeRow: function (i) { if (this.rows.length > 1) this.rows.splice(i, 1); },
        };
    });
});
</script>
@endpush
