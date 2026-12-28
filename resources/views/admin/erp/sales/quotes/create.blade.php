@extends('layouts.admin')

@section('title', 'Create Quote')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Create Quote</h1>
        <p class="text-[var(--color-steel)] mt-1">Create a new sales quote for a customer</p>
    </div>
    <a href="{{ route('admin.erp.sales.quotes.index') }}"
       class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Back to List
    </a>
</div>

<form method="POST" action="{{ route('admin.erp.sales.quotes.store') }}" class="space-y-6">
    @csrf

    {{-- Quote Details --}}
    <div class="bg-white rounded-xl border border-[var(--color-line)] p-6">
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Quote Details</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Customer <span class="text-[var(--color-red)]">*</span></label>
                <select name="customer_id" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    @foreach($customers as $customer)
                        <option value="{{ $customer->_id }}">{{ $customer->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Quote Number</label>
                <input type="text" name="quote_number" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Status <span class="text-[var(--color-red)]">*</span></label>
                <select name="status" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    <option value="draft">Draft</option>
                    <option value="sent">Sent</option>
                    <option value="accepted">Accepted</option>
                    <option value="rejected">Rejected</option>
                    <option value="expired">Expired</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Quote Date <span class="text-[var(--color-red)]">*</span></label>
                <input type="date" name="quote_date" required value="{{ now()->format('Y-m-d') }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mt-4">
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Valid Until <span class="text-[var(--color-red)]">*</span></label>
                <input type="date" name="valid_until" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Currency <span class="text-[var(--color-red)]">*</span></label>
                <select name="currency" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    <option value="PKR" selected>PKR</option>
                    <option value="USD">USD</option>
                    <option value="EUR">EUR</option>
                    <option value="GBP">GBP</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Discount %</label>
                <input type="number" name="discount_percent" step="0.01" value="0" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Notes</label>
                <textarea name="notes" rows="2" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent"></textarea>
            </div>
        </div>
    </div>

    {{-- Quote Lines --}}
    <div class="bg-white rounded-xl border border-[var(--color-line)] p-6 mt-6">
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Quote Lines</h2>
        <p class="text-[var(--color-steel)] mb-4">Add line items to the quote</p>
        <div id="quote-lines" class="space-y-3">
            @for($i = 0; $i < 1; $i++)
                <div class="grid grid-cols-1 md:grid-cols-7 gap-3">
                    <div class="lg:col-span-2">
                        <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Description</label>
                        <input type="text" name="quote_lines[{{ $i }}][description]" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent" placeholder="Enter description">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Quantity</label>
                        <input type="number" name="quote_lines[{{ $i }}][quantity]" min="1" value="1" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Unit Price</label>
                        <input type="number" name="quote_lines[{{ $i }}][unit_price]" step="0.01" min="0" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Total</label>
                        <input type="text" name="quote_lines[{{ $i }}][total]" readonly class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    </div>
                </div>
            @endfor>
        </div>
        <button type="button" id="add-line-btn"
                class="mt-3 text-[var(--color-red)] hover:text-[var(--color-ink)] transition-colors font-medium">
            Add Another Line
        </button>
    </div>

    {{-- Actions --}}
    <div class="flex justify-end gap-3 pt-4 border-t border-[var(--color-line)]">
        <a href="{{ route('admin.erp.sales.quotes.index') }}" class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-6 py-2.5 rounded-lg font-medium transition-colors">
            Cancel
        </a>
        <button type="submit" class="bg-[var(--color-red)] hover:bg-[var(--color-red)]/90 text-white px-6 py-2.5 rounded-lg font-medium transition-colors flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            Create Quote
        </button>
    </div>
</form>

@endsection

@push('scripts')
<script nonce="{{ $cspNonce }}">
    const lineCount = 1;

    document.getElementById('add-line-btn').addEventListener('click', function() {
        const container = document.getElementById('quote-lines');
        const newIndex = lineCount;
        const lineDiv = document.createElement('div');
        lineDiv.className = 'grid grid-cols-1 md:grid-cols-7 gap-3';
        lineDiv.innerHTML = `
            <div class="lg:col-span-2">
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Description</label>
                <input type="text" name="quote_lines[${newIndex}][description]" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent" placeholder="Enter description">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Quantity</label>
                <input type="number" name="quote_lines[${newIndex}][quantity]" min="1" value="1" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Unit Price</label>
                <input type="number" name="quote_lines[${newIndex}][unit_price]" step="0.01" min="0" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Total</label>
                <input type="text" name="quote_lines[${newIndex}][total]" readonly class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
        `;
        container.appendChild(lineDiv);
        lineCount++;
    });
</script>
@endpush