@extends('layouts.admin')
@section('title', 'Display Settings')
@section('header')
<div class="flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Display Settings</h1>
        <p class="text-sm text-[var(--color-steel)] mt-1">Catalog and currency preferences.</p>
    </div>
</div>
@endsection
@section('content')
<div class="flex gap-6">
    @include('admin.setting._nav')

    <form method="POST" action="{{ route('admin.settings.display.update') }}" class="flex-1 min-w-0 space-y-6">
        @csrf @method('PUT')

        <div class="bg-[var(--color-paper)] rounded-lg border hairline p-6" id="display">
            <h2 class="font-semibold text-[var(--color-ink)] mb-1 flex items-center"><i class="fa-solid fa-display mr-2 text-[var(--color-red)]"></i> Display Settings</h2>
            <p class="text-xs text-[var(--color-steel)] mb-4">Catalog and currency preferences.</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Currency</label>
                    <select name="currency" class="w-full border hairline rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
                        @foreach(['CHF' => 'CHF (Swiss Franc)', 'USD' => 'USD (US Dollar)', 'EUR' => 'EUR (Euro)', 'GBP' => 'GBP (British Pound)', 'INR' => 'INR (Indian Rupee)', 'PKR' => 'PKR (Pakistani Rupee)', 'CAD' => 'CAD (Canadian Dollar)', 'AUD' => 'AUD (Australian Dollar)'] as $code => $label)
                            <option value="{{ $code }}" {{ old('currency', $settings['currency'] ?? '') === $code ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('currency') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Products Per Page</label>
                    <input type="number" name="products_per_page" value="{{ old('products_per_page', $settings['products_per_page'] ?? '') }}" min="1" max="100" class="w-full border hairline rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
                    @error('products_per_page') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2 flex items-center justify-between p-4 border hairline rounded-lg">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-[var(--color-paper-dim)] rounded-lg flex items-center justify-center flex-shrink-0">
                            <i class="fa-solid fa-shield-check text-[var(--color-red)]"></i>
                        </div>
                        <div>
                            <span class="block text-sm font-medium text-[var(--color-ink)]">Show Trust / Benefits Section</span>
                            <p class="text-xs text-[var(--color-steel)]">Display the trust badges (Cash on Delivery, Secure Payment, Easy Returns, 24/7 Support) on the homepage.</p>
                        </div>
                    </div>
                    <a href="{{ route('admin.trust-benefits.settings') }}" class="text-[var(--color-red)] hover:underline text-sm font-medium flex items-center gap-1">
                        Configure <i class="fa-solid fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>

        <div class="sticky bottom-0 bg-[var(--color-paper)] border-t hairline p-4 flex justify-end">
            <button type="submit" class="bg-[var(--color-red)] text-white px-6 py-3 rounded-lg font-semibold hover:bg-[var(--color-red-dark)] flex items-center">
                <i class="fa-solid fa-save mr-2"></i> Save Settings
            </button>
        </div>
    </form>
</div>
@endsection
