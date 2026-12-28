@extends('layouts.admin')

@section('title', 'Order Settings')

@section('header')
<div class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Order Settings</h1>
        <p class="text-sm text-[var(--color-steel)] mt-1">Configure order numbering, inventory thresholds, and invoice settings.</p>
    </div>
    <a href="{{ route('admin.orders.index') }}" class="bg-[var(--color-paper-dim)] text-[var(--color-ink-soft)] px-4 py-2 rounded-lg text-sm font-medium hover:bg-[var(--color-line)] transition flex items-center gap-2">
        <i class="fa-solid fa-arrow-left mr-2"></i> Back to Orders
    </a>
</div>
@endsection

@section('content')
<form method="POST" action="{{ route('admin.orders.settings.update') }}" class="bg-[var(--color-paper)] rounded-lg border p-6 max-w-xl">
    @csrf
    @method('PUT')

    <div class="mb-6">
        <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Order Prefix</label>
        <input type="text" name="order_prefix" value="{{ old('order_prefix', $settings['order_prefix'] ?? '') }}" maxlength="20" class="w-full border rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
        @error('order_prefix') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
        <p class="mt-1 text-xs text-[var(--color-steel)]">Prefix for order numbers (e.g., ORD-0001).</p>
    </div>

    <div class="mb-6">
        <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Invoice Prefix</label>
        <input type="text" name="invoice_prefix" value="{{ old('invoice_prefix', $settings['invoice_prefix'] ?? '') }}" maxlength="20" class="w-full border rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
        @error('invoice_prefix') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
        <p class="mt-1 text-xs text-[var(--color-steel)]">Prefix for invoice numbers (e.g., INV-0001).</p>
    </div>

    <div class="mb-6">
        <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Low Stock Threshold</label>
        <input type="number" name="low_stock_threshold" value="{{ old('low_stock_threshold', $settings['low_stock_threshold'] ?? '') }}" min="0" class="w-full border rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
        @error('low_stock_threshold') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
        <p class="mt-1 text-xs text-[var(--color-steel)]">Products with quantity at or below this threshold are marked as low stock.</p>
    </div>

    <div class="flex justify-end">
        <button type="submit" class="bg-[var(--color-red)] text-white px-6 py-3 rounded-lg font-semibold hover:bg-[var(--color-red-dark)] flex items-center">
            <i class="fa-solid fa-save mr-2"></i> Save Settings
        </button>
    </div>
</form>
@endsection