@extends('layouts.admin')

@section('title', 'Create POS Transaction')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Create POS Transaction</h1>
        <p class="text-[var(--color-steel)] mt-1">Record a new point-of-sale transaction with line items</p>
    </div>
    <a href="{{ route('admin.erp.pos.transactions.index') }}"
       class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Back to List
    </a>
</div>

<form method="POST" action="{{ route('admin.erp.pos.transactions.store') }}" class="space-y-6" x-data="posLines()">
    @csrf

    <div class="bg-white rounded-xl border border-[var(--color-line)] p-6">
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Transaction Details</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Customer</label>
                <select name="customer_id" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    <option value="">Guest</option>
                    @foreach($customers as $customer)
                        <option value="{{ $customer->_id }}">{{ $customer->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Transaction Number</label>
                <input type="text" name="transaction_number" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Transaction Date</label>
                <input type="date" name="transaction_date" value="{{ now()->format('Y-m-d') }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Type</label>
                <select name="type" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    <option value="sale">Sale</option>
                    <option value="return">Return</option>
                    <option value="refund">Refund</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Payment Method <span class="text-[var(--color-red)]">*</span></label>
                <select name="payment_method_id" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    <option value="">Select payment method</option>
                    @foreach($paymentMethods as $method)
                        <option value="{{ $method->_id }}">{{ $method->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Total Amount <span class="text-[var(--color-red)]">*</span></label>
                <input type="number" name="total_amount" step="0.01" min="0" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Status</label>
                <select name="status" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    <option value="completed">Completed</option>
                    <option value="pending">Pending</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Notes</label>
                <textarea name="notes" rows="2" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent"></textarea>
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
                            <td class="py-2 pr-2">
                                <select :name="'lines[' + idx + '][product_id]'" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)]">
                                    <option value="">Select product</option>
                                    @foreach($products as $product)
                                        <option value="{{ $product->_id }}">{{ $product->name }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="py-2 pr-2">
                                <input type="number" :name="'lines[' + idx + '][quantity]'" step="0.01" min="0.01" value="1" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)]">
                            </td>
                            <td class="py-2 pr-2">
                                <input type="number" :name="'lines[' + idx + '][unit_price]'" step="0.01" min="0" value="0" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)]">
                            </td>
                            <td class="py-2 pr-2">
                                <input type="number" :name="'lines[' + idx + '][discount_percent]'" step="0.01" min="0" max="100" value="0" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)]">
                            </td>
                            <td class="py-2 pr-2">
                                <input type="number" :name="'lines[' + idx + '][tax_percent]'" step="0.01" min="0" value="0" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)]">
                            </td>
                            <td class="py-2 text-right">
                                <button type="button" @click="removeRow(idx)" :disabled="rows.length <= 1" class="text-[var(--color-red)] disabled:opacity-40 text-xs font-medium">Remove</button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <div class="flex justify-end gap-3 pt-4 border-t border-[var(--color-line)]">
        <a href="{{ route('admin.erp.pos.transactions.index') }}" class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-6 py-2.5 rounded-lg font-medium transition-colors">Cancel</a>
        <button type="submit" class="bg-[var(--color-red)] hover:bg-[var(--color-red)]/90 text-white px-6 py-2.5 rounded-lg font-medium transition-colors flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            Create Transaction
        </button>
    </div>
</form>

@endsection
@push('scripts')
<script nonce="{{ $cspNonce }}">
document.addEventListener('alpine:init', function () {
    window.Alpine.data('posLines', function () {
        return {
            rows: [1],
            addRow: function () { this.rows.push(this.rows.length + 1); },
            removeRow: function (i) { if (this.rows.length > 1) this.rows.splice(i, 1); },
        };
    });
});
</script>
@endpush
