@extends('layouts.admin')

@section('title', 'Tax Settings')

@section('header')
<div class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Tax Settings</h1>
        <p class="text-sm text-[var(--color-steel)] mt-1">Default tax rate applied when no specific tax rule matches.</p>
    </div>
    <a href="{{ route('admin.tax.index') }}" class="bg-[var(--color-paper-dim)] text-[var(--color-ink-soft)] px-4 py-2 rounded-lg text-sm font-medium hover:bg-[var(--color-line)] transition flex items-center gap-2">
        <i class="fa-solid fa-arrow-left mr-2"></i> Back to Tax Rules
    </a>
</div>
@endsection

@section('content')
<form method="POST" action="{{ route('admin.tax.settings.update') }}" class="bg-[var(--color-paper)] rounded-lg border p-6 max-w-xl">
    @csrf
    @method('PUT')

    <div class="mb-6">
        <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Default Tax Rate (%)</label>
        <input type="number" name="default_tax_rate" value="{{ old('default_tax_rate', $settings['default_tax_rate'] ?? '') }}" step="0.01" min="0" max="100" class="w-full border rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
        @error('default_tax_rate') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
        <p class="mt-1 text-xs text-[var(--color-steel)]">Applied when no tax rule matches the customer's location. Set to 0 for no default tax.</p>
    </div>

    <div class="flex justify-end">
        <button type="submit" class="bg-[var(--color-red)] text-white px-6 py-3 rounded-lg font-semibold hover:bg-[var(--color-red-dark)] flex items-center">
            <i class="fa-solid fa-save mr-2"></i> Save Settings
        </button>
    </div>
</form>
@endsection