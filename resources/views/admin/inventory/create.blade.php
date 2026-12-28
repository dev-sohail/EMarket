@extends('layouts.admin')

@section('title', 'Add Inventory')

@section('header')
<div class="flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Add Inventory</h1>
        <p class="text-sm text-[var(--color-steel)] mt-1">Create a new stock record for a product or variant.</p>
    </div>
    <a href="{{ route('admin.inventory.index') }}" class="text-[var(--color-steel)] hover:text-[var(--color-ink)] text-sm">Back to Inventory</a>
</div>
@endsection

@section('content')
<div class="max-w-2xl">
    <div class="bg-[var(--color-paper)] rounded-lg border p-6">
        <h2 class="font-semibold text-[var(--color-ink)] mb-4">New Inventory Record</h2>
        <form method="POST" action="{{ route('admin.inventory.store') }}" class="space-y-5">
            @csrf

            <div class="space-y-3">
                <label class="block text-sm font-medium text-[var(--color-ink-soft)]">Product</label>
                <select name="product_id" id="product_id" class="w-full border rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent" required data-action="loadVariants" data-arg-value="0">
                    <option value="">Select a product</option>
                    @foreach($products as $product)
                        <option value="{{ $product->getKey() }}">{{ $product->name }}</option>
                    @endforeach
                </select>
                @error('product_id') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
            </div>

            <div class="space-y-3" id="variant_group">
                <label class="block text-sm font-medium text-[var(--color-ink-soft)]">Variant (optional)</label>
                <select name="variant_id" id="variant_id" class="w-full border rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    <option value="">No variant (product-level stock)</option>
                </select>
                <p class="text-xs text-[var(--color-steel)]">Leave unset to manage stock at the product level.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="space-y-3">
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)]">Quantity</label>
                    <input type="number" name="quantity" min="0" value="{{ old('quantity', 0) }}" class="w-full border rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent" required>
                    @error('quantity') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>
                <div class="space-y-3">
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)]">Reorder Level</label>
                    <input type="number" name="reorder_level" min="0" value="{{ old('reorder_level') }}" class="w-full border rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    @error('reorder_level') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>
                <div class="space-y-3">
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)]">Maximum Stock</label>
                    <input type="number" name="max_stock" min="0" value="{{ old('max_stock') }}" class="w-full border rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    @error('max_stock') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="space-y-3">
                <label class="block text-sm font-medium text-[var(--color-ink-soft)]">Reason</label>
                <select name="reason" class="w-full border rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent" required>
                    <option value="">Select a reason...</option>
                    <option value="restock">Restock / Purchase</option>
                    <option value="initial">Initial Stock</option>
                    <option value="correction">Inventory Correction</option>
                    <option value="transfer">Transfer Between Locations</option>
                    <option value="other">Other</option>
                </select>
                @error('reason') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
            </div>

            <div class="space-y-3">
                <label class="block text-sm font-medium text-[var(--color-ink-soft)]">Additional Notes (Optional)</label>
                <textarea name="note" rows="3" class="w-full border rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent" placeholder="Any additional details...">{{ old('note') }}</textarea>
                @error('note') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
            </div>

            <div class="flex items-center gap-3 pt-4">
                <button type="submit" class="bg-[var(--color-red)] text-white px-6 py-2.5 rounded-lg text-sm font-medium hover:bg-[var(--color-red-dark)] transition flex items-center gap-2">
                    <i class="fa-solid fa-boxes-stacked"></i> Add Inventory
                </button>
                <a href="{{ route('admin.inventory.index') }}" class="border border-[var(--color-line)] text-[var(--color-ink)] px-6 py-2.5 rounded-lg text-sm font-medium hover:bg-[var(--color-paper-dim)] transition">Cancel</a>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script nonce="{{ $cspNonce ?? "" }}">
function loadVariants(productId) {
    const variantSelect = document.getElementById('variant_id');
    variantSelect.innerHTML = '<option value="">Loading variants...</option>';

    if (!productId) {
        variantSelect.innerHTML = '<option value="">No variant (product-level stock)</option>';
        return;
    }

    fetch('{{ route('admin.products.variants') }}?product_id='+encodeURIComponent(productId))
        .then(response => response.json())
        .then(data => {
            variantSelect.innerHTML = '<option value="">No variant (product-level stock)</option>';
            data.variants.forEach(function(v) {
                var opt = document.createElement('option');
                opt.value = v._id;
                opt.text = v.name + ' (SKU: ' + (v.sku || '-') + ')';
                variantSelect.add(opt);
            });
        })
        .catch(() => {
            variantSelect.innerHTML = '<option value="">No variant (product-level stock)</option>';
        });
}
</script>
@endpush
