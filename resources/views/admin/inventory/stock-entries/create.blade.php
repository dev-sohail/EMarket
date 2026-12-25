@extends('layouts.admin')

@section('title', 'New Stock Entry')

@section('header')
<div class="flex items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">New Stock Entry</h1>
        <p class="text-sm text-[var(--color-steel)] mt-1">Post a receipt, opening balance, adjustment or issue against a lot.</p>
    </div>
    <a href="{{ route('admin.inventory.stock-entries.index') }}" class="text-[var(--color-steel)] hover:text-[var(--color-ink)] text-sm">Back to Entries</a>
</div>
@endsection

@section('content')
<div class="max-w-3xl">
    <form method="POST" action="{{ route('admin.inventory.stock-entries.store') }}" class="bg-[var(--color-paper)] rounded-lg border hairline p-6 space-y-5">
        @csrf

        <div class="grid sm:grid-cols-2 gap-5">
            <div>
                <label class="block text-sm font-medium mb-1">Type</label>
                <select name="type" class="w-full border hairline rounded-lg px-4 py-2.5 text-sm" required>
                    @foreach($types as $type)
                        <option value="{{ $type }}" @selected(old('type', $defaults['type']) === $type)>{{ ucfirst($type) }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-[var(--color-steel)]">Receipts, openings and returns add stock. Issues and damage remove it. Adjustments use the sign you enter.</p>
                @error('type') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Lot / Batch Number</label>
                <input type="text" name="lot_number" value="{{ old('lot_number', $defaults['lot_number']) }}" placeholder="DEFAULT" maxlength="100"
                       class="w-full border hairline rounded-lg px-4 py-2.5 text-sm">
                <p class="mt-1 text-xs text-[var(--color-steel)]">Leave blank to use the DEFAULT lot for this product.</p>
                @error('lot_number') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="grid sm:grid-cols-2 gap-5">
            <div>
                <label class="block text-sm font-medium mb-1">Product</label>
                <select name="product_id" class="w-full border hairline rounded-lg px-4 py-2.5 text-sm" required>
                    <option value="">Select a product</option>
                    @foreach($products as $product)
                        <option value="{{ $product->getKey() }}" @selected(old('product_id', $defaults['product_id']) === $product->getKey())>{{ $product->name }} ({{ $product->sku }})</option>
                    @endforeach
                </select>
                @error('product_id') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Variant (optional)</label>
                <select name="variant_id" class="w-full border hairline rounded-lg px-4 py-2.5 text-sm">
                    <option value="">Product-level stock</option>
                    @foreach($products as $product)
                        @foreach($product->variants as $variant)
                            <option value="{{ $variant->getKey() }}" @selected(old('variant_id', $defaults['variant_id']) === $variant->getKey())>
                                {{ $product->name }} — {{ $variant->name }} ({{ $variant->sku }})
                            </option>
                        @endforeach
                    @endforeach
                </select>
                @error('variant_id') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="grid sm:grid-cols-3 gap-5">
            <div>
                <label class="block text-sm font-medium mb-1">Quantity</label>
                <input type="number" name="quantity" value="{{ old('quantity') }}" class="w-full border hairline rounded-lg px-4 py-2.5 text-sm" required>
                <p class="mt-1 text-xs text-[var(--color-steel)]">Positive whole number for receipts, openings, returns, issues and damage. Signed for adjustments.</p>
                @error('quantity') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Unit Cost</label>
                <input type="number" step="0.01" min="0" name="unit_cost" value="{{ old('unit_cost', 0) }}" class="w-full border hairline rounded-lg px-4 py-2.5 text-sm">
                @error('unit_cost') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Entry Date</label>
                <input type="date" name="entry_date" value="{{ old('entry_date', now()->toDateString()) }}" class="w-full border hairline rounded-lg px-4 py-2.5 text-sm">
                @error('entry_date') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="grid sm:grid-cols-2 gap-5">
            <div>
                <label class="block text-sm font-medium mb-1">Supplier / Source</label>
                <input type="text" name="supplier" value="{{ old('supplier') }}" class="w-full border hairline rounded-lg px-4 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Location</label>
                <input type="text" name="location" value="{{ old('location') }}" class="w-full border hairline rounded-lg px-4 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Expiry Date</label>
                <input type="date" name="expiry_date" value="{{ old('expiry_date') }}" class="w-full border hairline rounded-lg px-4 py-2.5 text-sm">
                @error('expiry_date') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Reference</label>
                <input type="text" name="reference" value="{{ old('reference') }}" placeholder="PO, GRN or invoice #" class="w-full border hairline rounded-lg px-4 py-2.5 text-sm">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Notes</label>
            <textarea name="notes" rows="3" class="w-full border hairline rounded-lg px-4 py-2.5 text-sm">{{ old('notes') }}</textarea>
        </div>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="btn btn-primary">Post Stock Entry</button>
            <a href="{{ route('admin.inventory.stock-entries.index') }}" class="border border-[var(--color-line)] px-6 py-2.5 rounded-lg text-sm">Cancel</a>
        </div>
    </form>
</div>
@endsection
