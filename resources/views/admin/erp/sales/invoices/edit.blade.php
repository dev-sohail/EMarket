@extends('layouts.admin')

@section('title', 'Edit Invoice')

@section('content')
@php
    $rows = $invoice->lines->map(fn ($l) => [
        'product_id' => $l->product_id,
        'quantity' => $l->qty,
        'unit_price' => $l->unit_price,
        'discount_percent' => $l->discount_percent,
        'tax_percent' => $l->tax_rate,
    ])->values();
    if ($rows->isEmpty()) {
        $rows = collect([['product_id' => '', 'quantity' => 1, 'unit_price' => 0, 'discount_percent' => 0, 'tax_percent' => 0]]);
    }
@endphp

<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Edit Invoice</h1>
        <p class="text-[var(--color-steel)] mt-1">{{ $invoice->invoice_number }}</p>
    </div>
    <a href="{{ route('admin.erp.sales.invoices.show', $invoice) }}"
       class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Back
    </a>
</div>

<form method="POST" action="{{ route('admin.erp.sales.invoices.update', $invoice) }}" class="space-y-6" x-data="invoiceLines(@json($rows))">
    @csrf
    @method('PUT')

    <div class="bg-white rounded-xl border border-[var(--color-line)] p-6">
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Invoice Details</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Invoice Number <span class="text-[var(--color-red)]">*</span></label>
                <input type="text" name="invoice_number" value="{{ old('invoice_number', $invoice->invoice_number) }}" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Customer <span class="text-[var(--color-red)]">*</span></label>
                <select name="customer_id" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    @foreach($customers as $customer)
                        <option value="{{ $customer->_id }}" {{ old('customer_id', $invoice->customer_id) == $customer->_id ? 'selected' : '' }}>{{ $customer->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Order</label>
                <select name="order_id" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    <option value="">None</option>
                    @foreach($orders as $order)
                        <option value="{{ $order->_id }}" {{ old('order_id', $invoice->order_id) == $order->_id ? 'selected' : '' }}>{{ $order->order_number }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Payment Method</label>
                <select name="payment_method" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    <option value="">None</option>
                    @foreach($paymentMethods as $pm)
                        <option value="{{ $pm->code ?? $pm->name }}" {{ old('payment_method', $invoice->payment_method) == ($pm->code ?? $pm->name) ? 'selected' : '' }}>{{ $pm->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mt-4">
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Issued At <span class="text-[var(--color-red)]">*</span></label>
                <input type="date" name="issued_at" value="{{ old('issued_at', $invoice->issued_at?->format('Y-m-d')) }}" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Due At</label>
                <input type="date" name="due_at" value="{{ old('due_at', $invoice->due_at?->format('Y-m-d')) }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Status</label>
                <select name="status" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    @foreach(['draft','sent','paid','partially_paid','overdue','cancelled','refunded'] as $s)
                        <option value="{{ $s }}" {{ old('status', $invoice->status) === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Payment Status</label>
                <select name="payment_status" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    <option value="pending" {{ old('payment_status', $invoice->payment_status) === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="paid" {{ old('payment_status', $invoice->payment_status) === 'paid' ? 'selected' : '' }}>Paid</option>
                    <option value="failed" {{ old('payment_status', $invoice->payment_status) === 'failed' ? 'selected' : '' }}>Failed</option>
                    <option value="refunded" {{ old('payment_status', $invoice->payment_status) === 'refunded' ? 'selected' : '' }}>Refunded</option>
                </select>
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mt-4">
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Shipping Cost</label>
                <input type="number" name="shipping_cost" step="0.01" min="0" value="{{ old('shipping_cost', $invoice->shipping_cost) }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Additional Charges</label>
                <input type="number" name="additional_charges" step="0.01" min="0" value="{{ old('additional_charges', $invoice->additional_charges) }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-[var(--color-line)] p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-semibold text-[var(--color-ink)]">Line Items</h2>
            <button type="button" @click="addRow()" class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-3 py-1.5 rounded-lg text-sm font-medium transition-colors">+ Add Row</button>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-[var(--color-steel)] border-b border-[var(--color-line)]">
                    <tr>
                        <th class="text-left py-2 pr-2">Product</th>
                        <th class="text-left py-2 pr-2">Quantity</th>
                        <th class="text-left py-2 pr-2">Unit Price</th>
                        <th class="text-left py-2 pr-2">Discount %</th>
                        <th class="text-left py-2 pr-2">Tax %</th>
                        <th class="w-10"></th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="(row, idx) in rows" :key="idx">
                        <tr class="border-b border-[var(--color-line)]">
                            <td class="py-2 pr-2"><select :name="'lines[' + idx + '][product_id]'" x-model="row.product_id" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)]"><option value="">Select product</option>@foreach($products as $product)<option value="{{ $product->_id }}">{{ $product->name }}</option>@endforeach</select></td>
                            <td class="py-2 pr-2"><input type="number" :name="'lines[' + idx + '][quantity]'" x-model="row.quantity" step="0.01" min="0.01" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)]"></td>
                            <td class="py-2 pr-2"><input type="number" :name="'lines[' + idx + '][unit_price]'" x-model="row.unit_price" step="0.01" min="0" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)]"></td>
                            <td class="py-2 pr-2"><input type="number" :name="'lines[' + idx + '][discount_percent]'" x-model="row.discount_percent" step="0.01" min="0" max="100" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)]"></td>
                            <td class="py-2 pr-2"><input type="number" :name="'lines[' + idx + '][tax_percent]'" x-model="row.tax_percent" step="0.01" min="0" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)]"></td>
                            <td class="py-2 text-right"><button type="button" @click="removeRow(idx)" :disabled="rows.length <= 1" class="text-[var(--color-red)] disabled:opacity-40 text-xs font-medium">Remove</button></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <div class="flex justify-end gap-3 pt-4 border-t border-[var(--color-line)]">
        <a href="{{ route('admin.erp.sales.invoices.show', $invoice) }}" class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-6 py-2.5 rounded-lg font-medium transition-colors">
            Cancel
        </a>
        <button type="submit" class="bg-[var(--color-red)] hover:bg-[var(--color-red)]/90 text-white px-6 py-2.5 rounded-lg font-medium transition-colors flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            Update Invoice
        </button>
    </div>
</form>

@endsection
@push('scripts')
<script nonce="{{ $cspNonce }}">
document.addEventListener('alpine:init', function () {
    window.Alpine.data('invoiceLines', function (initial) {
        const rows = initial || [1, 2, 3];
        const isObject = rows.length && typeof rows[0] === 'object' && rows[0] !== null;
        return {
            rows: rows,
            addRow: function () {
                if (isObject) this.rows.push({ product_id: '', quantity: 1, unit_price: 0, discount_percent: 0, tax_percent: 0 });
                else this.rows.push(this.rows.length + 1);
            },
            removeRow: function (i) {
                if (this.rows.length > 1) this.rows.splice(i, 1);
            },
        };
    });
});
</script>
@endpush
