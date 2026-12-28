@extends('layouts.admin')

@section('title', 'Returns Settings')

@section('header')
<div class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Returns Settings</h1>
        <p class="text-sm text-[var(--color-steel)] mt-1">Configure return policy for the store.</p>
    </div>
    <a href="{{ route('admin.returns.index') }}" class="bg-[var(--color-paper-dim)] text-[var(--color-ink-soft)] px-4 py-2 rounded-lg text-sm font-medium hover:bg-[var(--color-line)] transition flex items-center gap-2">
        <i class="fa-solid fa-arrow-left mr-2"></i> Back to Returns
    </a>
</div>
@endsection

@section('content')
<form method="POST" action="{{ route('admin.returns.settings.update') }}" class="bg-[var(--color-paper)] rounded-lg border p-6 max-w-xl">
    @csrf
    @method('PUT')

    <div class="mb-6">
        <div class="flex items-center gap-3">
            <input type="hidden" name="returns_enabled" value="0">
            <input type="checkbox" name="returns_enabled" value="1" id="returns_enabled" {{ old('returns_enabled', $settings['returns_enabled'] ?? true) ? 'checked' : '' }} class="h-5 w-5 rounded border-[var(--color-line)] text-[var(--color-red)] focus:ring-[var(--color-red)]">
            <label for="returns_enabled" class="text-sm font-medium text-[var(--color-ink-soft)] cursor-pointer">Enable Returns</label>
        </div>
        @error('returns_enabled') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
        <p class="mt-1 text-xs text-[var(--color-steel)]">When disabled, customers cannot initiate returns and the returns section is hidden from the storefront.</p>
    </div>

    <div class="flex justify-end">
        <button type="submit" class="bg-[var(--color-red)] text-white px-6 py-3 rounded-lg font-semibold hover:bg-[var(--color-red-dark)] flex items-center">
            <i class="fa-solid fa-save mr-2"></i> Save Settings
        </button>
    </div>
</form>
@endsection