@extends('layouts.admin')

@section('title', 'Edit Bill')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Edit Bill</h1>
        <p class="text-[var(--color-steel)] mt-1">{{ $bill->bill_number }}</p>
    </div>
    <a href="{{ route('admin.erp.purchasing.bills.show', $bill) }}"
       class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Back to Details
    </a>
</div>

<form method="POST" action="{{ route('admin.erp.purchasing.bills.update', $bill) }}" class="space-y-6">
    @csrf
    @method('PUT')

    {{-- Bill Details --}}
    <div class="bg-white rounded-xl border border-[var(--color-line)] p-6">
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Bill Details</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Company</label>
                <select name="company_id" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    @foreach($companies as $company)
                        <option value="{{ $company->_id }}" {{ $bill->company_id == $company->_id ? 'selected' : '' }}>
                            {{ $company->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Bill Number</label>
                <input type="text" name="bill_number" value="{{ $bill->bill_number }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent" readonly>
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Supplier</label>
                <select name="supplier_id" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    @foreach($suppliers as $supplier)
                        <option value="{{ $supplier->_id }}" {{ $bill->supplier_id == $supplier->_id ? 'selected' : '' }}>
                            {{ $supplier->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mt-4">
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Goods Receipt</label>
                <select name="grn_id" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    <option value="">None</option>
                    @foreach($goodsReceipts as $grn)
                        <option value="{{ $grn->_id }}" {{ $bill->grn_id == $grn->_id ? 'selected' : '' }}>
                            {{ $grn->grn_number }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Bill Date</label>
                <input type="date" name="bill_date" value="{{ $bill->bill_date->format('Y-m-d') }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Due Date</label>
                <input type="date" name="due_date" value="{{ $bill->due_date->format('Y-m-d') }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Currency</label>
                <select name="currency" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    @foreach(['PKR', 'USD', 'EUR', 'GBP'] as $curr)
                        <option value="{{ $curr }}" {{ $bill->currency == $curr ? 'selected' : '' }}>{{ $curr }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mt-4">
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Exchange Rate</label>
                <input type="number" name="exchange_rate" step="0.000001" value="{{ $bill->exchange_rate }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Status</label>
                <select name="status" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    @foreach(['draft', 'pending', 'approved', 'paid', 'partially_paid', 'overdue', 'cancelled'] as $status)
                        <option value="{{ $status }}" {{ $bill->status == $status ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    {{-- Line Items --}}
    <div class="bg-white rounded-xl border border-[var(--color-line)] p-6">
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Line Items</h2>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-[var(--color-paper-dim)] border-b border-[var(--color-line)]">
                    <tr>
                        <th class="px-3 py-2 text-left text-xs font-semibold text-[var(--color-steel)] uppercase">Description</th>
                        <th class="px-3 py-2 text-right text-xs font-semibold text-[var(--color-steel)] uppercase">Qty</th>
                        <th class="px-3 py-2 text-right text-xs font-semibold text-[var(--color-steel)] uppercase">Unit Price</th>
                        <th class="px-3 py-2 text-right text-xs font-semibold text-[var(--color-steel)] uppercase">Tax %</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--color-line)]">
                    @foreach($bill->lines as $i => $line)
                        <tr>
                            <td class="px-3 py-2"><input type="text" name="lines[{{ $i }}][description]" value="{{ $line->description }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)]"></td>
                            <td class="px-3 py-2 w-24"><input type="number" step="0.01" min="0" name="lines[{{ $i }}][quantity]" value="{{ $line->qty }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] text-right"></td>
                            <td class="px-3 py-2 w-32"><input type="number" step="0.01" min="0" name="lines[{{ $i }}][unit_price]" value="{{ $line->unit_price }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] text-right"></td>
                            <td class="px-3 py-2 w-24"><input type="number" step="0.01" min="0" name="lines[{{ $i }}][tax_percent]" value="{{ round(($line->tax_rate ?? 0) * 100, 2) }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] text-right"></td>
                        </tr>
                    @endforeach
                    @for($i = $bill->lines->count(); $i < max(8, $bill->lines->count()); $i++)
                        <tr>
                            <td class="px-3 py-2"><input type="text" name="lines[{{ $i }}][description]" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)]"></td>
                            <td class="px-3 py-2 w-24"><input type="number" step="0.01" min="0" name="lines[{{ $i }}][quantity]" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] text-right"></td>
                            <td class="px-3 py-2 w-32"><input type="number" step="0.01" min="0" name="lines[{{ $i }}][unit_price]" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] text-right"></td>
                            <td class="px-3 py-2 w-24"><input type="number" step="0.01" min="0" name="lines[{{ $i }}][tax_percent]" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] text-right"></td>
                        </tr>
                    @endfor
                </tbody>
            </table>
        </div>
        <p class="text-xs text-[var(--color-steel)] mt-2">Leave unused rows blank. Totals are recalculated on save.</p>
    </div>

    {{-- Actions --}}
    <div class="flex justify-end gap-3 pt-4 border-t border-[var(--color-line)]">
        <a href="{{ route('admin.erp.purchasing.bills.show', $bill) }}" class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-6 py-2.5 rounded-lg font-medium transition-colors">
            Cancel
        </a>
        <button type="submit" class="bg-[var(--color-red)] hover:bg-[var(--color-red)]/90 text-white px-6 py-2.5 rounded-lg font-medium transition-colors flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            Update Bill
        </button>
    </div>
</form>

@endsection
