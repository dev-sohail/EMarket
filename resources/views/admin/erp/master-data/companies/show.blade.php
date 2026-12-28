@extends('layouts.admin')

@section('title', 'Company Details: ' . $company->name)

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Company Details</h1>
        <p class="text-[var(--color-steel)] mt-1">{{ $company->name }}</p>
    </div>
    <div class="flex items-center gap-3">
        <a href="{{ route('admin.erp.master-data.companies.index') }}"
           class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Back
        </a>
        <a href="{{ route('admin.erp.master-data.companies.edit', $company) }}"
           class="bg-[var(--color-ink)] hover:bg-[var(--color-ink-soft)] text-white px-4 py-2 rounded-lg font-medium transition-colors">Edit</a>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-xl border border-[var(--color-line)] p-6">
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Company Information</h2>
        <dl class="space-y-3">
            <div>
                <dt class="text-sm font-medium text-[var(--color-steel)]">Name</dt>
                <dd class="font-medium text-[var(--color-ink)]">{{ $company->name }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-[var(--color-steel)]">Registration Number</dt>
                <dd class="font-mono text-[var(--color-ink)]">{{ $company->registration_number ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-[var(--color-steel)]">NTN</dt>
                <dd class="text-[var(--color-ink)]">{{ $company->ntn ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-[var(--color-steel)]">STRN</dt>
                <dd class="text-[var(--color-ink)]">{{ $company->strn ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-[var(--color-steel)]">Address</dt>
                <dd class="text-[var(--color-ink)]">{{ $company->address ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-[var(--color-steel)]">Status</dt>
                <dd class="{{ $company->is_active ? 'text-[var(--color-sale)]' : 'text-[var(--color-red)]' }}">
                    {{ $company->is_active ? 'Active' : 'Inactive' }}
                </dd>
            </div>
        </dl>
    </div>

    <div class="bg-white rounded-xl border border-[var(--color-line)] p-6">
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Relations</h2>
        <dl class="space-y-3">
            <div>
                <dt class="text-sm font-medium text-[var(--color-steel)]">Locations</dt>
                <dd class="text-[var(--color-ink)]">{{ $company->locations->count() }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-[var(--color-steel)]">Suppliers</dt>
                <dd class="text-[var(--color-ink)]">{{ $company->suppliers->count() }}</dd>
            </div>
        </dl>
    </div>

    <div class="bg-white rounded-xl border border-[var(--color-line)] p-6">
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Settings</h2>
        @if(empty($company->settings))
            <p class="text-[var(--color-steel)]">No settings configured.</p>
        @else
            <pre class="text-xs font-mono text-[var(--color-ink)] bg-[var(--color-paper-dim)] rounded-lg p-3 overflow-x-auto">{{ json_encode($company->settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
        @endif
    </div>
</div>
@endsection