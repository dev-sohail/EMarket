@extends('layouts.admin')

@section('title', 'Data Export')

@section('content')
<div class="max-w-2xl mx-auto">
    <h1 class="text-2xl font-bold text-[var(--color-ink)] mb-2">Full Data Export</h1>
    <p class="text-[var(--color-steel)] mb-6">Export all site data as a ZIP archive of CSV files. This action is restricted and audited.</p>

    <div class="bg-white rounded-xl border border-[var(--color-line)] p-6 space-y-4">
        <div class="bg-[var(--color-amber)]/20 border border-[var(--color-amber)] rounded-lg p-4 text-sm text-[var(--color-ink-soft)]">
            <strong>Security notice:</strong> This export contains sensitive data. Confirm your identity and type the exact phrase below.
        </div>

        <form method="POST" action="{{ route('admin.data-export.export') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Confirmation phrase</label>
                <input type="text" name="confirmation" required placeholder="EXPORT ALL DATA" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)]">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Current password</label>
                <input type="password" name="password" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)]">
            </div>
            <button type="submit" class="bg-[var(--color-red)] hover:bg-[var(--color-red-dark)] text-white px-6 py-2.5 rounded-lg font-medium transition-colors">
                Download Full Export
            </button>
        </form>
    </div>
</div>
@endsection
