@extends('layouts.admin')

@section('title', 'Trust Section Settings')

@section('header')
<div class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Trust Section Settings</h1>
        <p class="text-sm text-[var(--color-steel)] mt-1">Enable/disable the trust badges section on the homepage.</p>
    </div>
    <a href="{{ route('admin.trust-benefits.index') }}" class="bg-[var(--color-paper-dim)] text-[var(--color-ink-soft)] px-4 py-2 rounded-lg text-sm font-medium hover:bg-[var(--color-line)] transition flex items-center gap-2">
        <i class="fa-solid fa-arrow-left mr-2"></i> Back to Trust Benefits
    </a>
</div>
@endsection

@section('content')
<form method="POST" action="{{ route('admin.trust-benefits.settings.update') }}" class="bg-[var(--color-paper)] rounded-lg border p-6 max-w-xl">
    @csrf
    @method('PUT')

    <div class="mb-6">
        <div class="flex items-center gap-3">
            <input type="hidden" name="trust_section_enabled" value="0">
            <input type="checkbox" name="trust_section_enabled" value="1" id="trust_section_enabled" {{ old('trust_section_enabled', $settings['trust_section_enabled'] ?? false) ? 'checked' : '' }} class="h-5 w-5 rounded border-[var(--color-line)] text-[var(--color-red)] focus:ring-[var(--color-red)]">
            <label for="trust_section_enabled" class="text-sm font-medium text-[var(--color-ink-soft)] cursor-pointer">Enable Trust / Benefits Section</label>
        </div>
        @error('trust_section_enabled') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
        <p class="mt-1 text-xs text-[var(--color-steel)]">Display the trust badges configured below on the homepage.</p>
    </div>

    <div class="flex justify-end">
        <button type="submit" class="bg-[var(--color-red)] text-white px-6 py-3 rounded-lg font-semibold hover:bg-[var(--color-red-dark)] flex items-center">
            <i class="fa-solid fa-save mr-2"></i> Save Settings
        </button>
    </div>
</form>
@endsection