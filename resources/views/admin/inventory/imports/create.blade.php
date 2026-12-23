@extends('layouts.admin')

@section('title', 'New Stock Import')

@section('header')
<div class="flex items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">New Stock Import</h1>
        <p class="text-sm text-[var(--color-steel)] mt-1">Upload a CSV to stage stock rows. Nothing changes until you post the import.</p>
    </div>
    <a href="{{ route('admin.inventory.imports.index') }}" class="text-[var(--color-steel)] hover:text-[var(--color-ink)] text-sm">Back to Imports</a>
</div>
@endsection

@section('content')
<div class="grid lg:grid-cols-3 gap-6">
    <form method="POST" action="{{ route('admin.inventory.imports.store') }}" enctype="multipart/form-data"
          class="lg:col-span-2 bg-[var(--color-paper)] rounded-lg border hairline p-6 space-y-5">
        @csrf
        <div>
            <label class="block text-sm font-medium mb-1">CSV File</label>
            <input type="file" name="stock_file" accept=".csv,text/csv" class="w-full border hairline rounded-lg px-4 py-2.5 text-sm" required>
            <p class="mt-1 text-xs text-[var(--color-steel)]">Maximum 2 MB. The first row must be the header.</p>
            @error('stock_file') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Notes</label>
            <textarea name="notes" rows="3" class="w-full border hairline rounded-lg px-4 py-2.5 text-sm">{{ old('notes') }}</textarea>
        </div>
        <button type="submit" class="btn btn-primary">Stage Import</button>
    </form>

    <div class="bg-[var(--color-paper)] rounded-lg border hairline p-6">
        <h2 class="font-display font-semibold mb-3">CSV columns</h2>
        <p class="text-xs text-[var(--color-steel)] mb-4">Headers are case-insensitive. Only product and quantity are required.</p>
        <ul class="text-sm space-y-2 list-disc list-inside">
            <li><code>product</code> — product ID or SKU</li>
            <li><code>variant</code> — variant ID or SKU (optional)</li>
            <li><code>lot_number</code> / <code>batch</code></li>
            <li><code>type</code> — receipt, opening, adjustment, issue, return, damage</li>
            <li><code>quantity</code> / <code>qty</code></li>
            <li><code>unit_cost</code> / <code>cost</code></li>
            <li><code>entry_date</code>, <code>expiry_date</code></li>
            <li><code>reference</code>, <code>notes</code></li>
        </ul>
        <pre class="mt-4 p-3 bg-[var(--color-paper-dim)] rounded text-xs overflow-x-auto">product,lot_number,quantity,unit_cost,entry_date
PRD-SKU,DEFAULT,25,12.50,2026-12-21</pre>
    </div>
</div>
@endsection
