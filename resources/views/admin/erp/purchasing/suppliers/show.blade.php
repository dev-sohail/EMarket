@extends('layouts.admin')

@section('title', 'Supplier Details')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Supplier Details</h1>
        <p class="text-[var(--color-steel)] mt-1">{{ $supplier->name }} ({{ $supplier->code }})</p>
    </div>
    <a href="{{ route('admin.erp.purchasing.suppliers.edit', $supplier) }}"
       class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Edit
    </a>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    <div>
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Supplier Information</h2>
        <dl class="space-y-2">
            <dt class="text-sm font-medium text-[var(--color-steel)]">Code</dt>
            <dd class="font-mono text-[var(--color-ink)]">{{ $supplier->code }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Name</dt>
            <dd class="font-medium text-[var(--color-ink)]">{{ $supplier->name }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Company</dt>
            <dd class="text-[var(--color-steel)]">
                <a href="{{ route('admin.erp.master-data.companies.show', $supplier->company) }}" class="hover:text-[var(--color-ink)]">
                    {{ $supplier->company->name ?? 'N/A' }}
                </a>
            </dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Address</dt>
            <dd class="text-[var(--color-steel)]">{{ $supplier->address ?? '-' }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Phone</dt>
            <dd class="text-[var(--color-steel)]">{{ $supplier->phone ?? '-' }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Email</dt>
            <dd class="text-[var(--color-steel)]">{{ $supplier->email ?? '-' }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">NTN</dt>
            <dd class="text-[var(--color-steel)]">{{ $supplier->ntn ?? '-' }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">STRN</dt>
            <dd class="text-[var(--color-steel)]">{{ $supplier->strn ?? '-' }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Status</dt>
            <dd class="{{ $supplier->is_active ? 'text-[var(--color-sale)]' : 'text-[var(--color-red)]' }}">
                {{ $supplier->is_active ? 'Active' : 'Inactive' }}
            </dd>
        </dl>
    </div>

    <div>
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4 mt-6">Contact & Terms</h2>
        <dl class="space-y-2">
            <dt class="text-sm font-medium text-[var(--color-steel)]">Contact Person</dt>
            <dd class="text-[var(--color-steel)]">{{ $supplier->contact_person ?? '-' }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Credit Limit</dt>
            <dd class="font-mono text-[var(--color-ink)]">{{ number_format($supplier->credit_limit ?? 0, 2) }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Bank Details</dt>
            <dd class="text-[var(--color-steel)]">{{ $supplier->bank_details ?? '-' }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Currency</dt>
            <dd class="font-mono text-[var(--color-ink)]">{{ $supplier->currency }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Payment Terms</dt>
            <dd class="text-[var(--color-steel)]">{{ $supplier->payment_terms ? str_replace('_', ' ', ucfirst($supplier->payment_terms)) : '-' }}</dd>
        </dl>
    </div>
</div>

@endsection
