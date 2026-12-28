@extends('layouts.admin')

@section('title', 'Edit Supplier')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Edit Supplier</h1>
        <p class="text-[var(--color-steel)] mt-1">{{ $supplier->name }} ({{ $supplier->code }})</p>
    </div>
    <a href="{{ route('admin.erp.purchasing.suppliers.show', $supplier) }}"
       class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Back to Details
    </a>
</div>

<form method="POST" action="{{ route('admin.erp.purchasing.suppliers.update', $supplier) }}" class="space-y-6">
    @csrf
    @method('PUT')

    {{-- Supplier Details --}}
    <div class="bg-white rounded-xl border border-[var(--color-line)] p-6">
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Supplier Details</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Company</label>
                <select name="company_id" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    @foreach($companies as $company)
                        <option value="{{ $company->_id }}" {{ $supplier->company_id == $company->_id ? 'selected' : '' }}>
                            {{ $company->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Code <span class="text-[var(--color-red)]">*</span></label>
                <input type="text" name="code" value="{{ $supplier->code }}" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Name <span class="text-[var(--color-red)]">*</span></label>
                <input type="text" name="name" value="{{ $supplier->name }}" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mt-4">
            <div class="lg:col-span-2">
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Address</label>
                <textarea name="address" rows="2" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">{{ $supplier->address }}</textarea>
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Phone</label>
                <input type="tel" name="phone" value="{{ $supplier->phone }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Email</label>
                <input type="email" name="email" value="{{ $supplier->email }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mt-4">
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Contact Person</label>
                <input type="text" name="contact_person" value="{{ $supplier->contact_person }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Credit Limit</label>
                <input type="number" step="0.01" name="credit_limit" value="{{ $supplier->credit_limit }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div class="lg:col-span-2">
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Bank Details</label>
                <input type="text" name="bank_details" value="{{ $supplier->bank_details }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">NTN</label>
                <input type="text" name="ntn" value="{{ $supplier->ntn }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mt-4">
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">STRN</label>
                <input type="text" name="strn" value="{{ $supplier->strn }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Currency</label>
                <select name="currency" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    @foreach(['PKR', 'USD', 'EUR', 'GBP'] as $curr)
                        <option value="{{ $curr }}" {{ $supplier->currency == $curr ? 'selected' : '' }}>{{ $curr }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Payment Terms</label>
                <select name="payment_terms" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    @foreach(['immediate', 'net_7', 'net_15', 'net_30', 'net_45', 'net_60'] as $term)
                        <option value="{{ $term }}" {{ $supplier->payment_terms == $term ? 'selected' : '' }}>{{ str_replace('_', ' ', ucfirst($term)) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Status</label>
                <div class="flex">
                    <label class="flex items-center px-2 py-0.5 rounded bg-[var(--color-paper-dim)] text-xs font-medium text-[var(--color-steel)] mr-2 cursor-pointer">
                        <input type="radio" name="is_active" value="1" {{ $supplier->is_active ? 'checked' : '' }} class="rounded bg-white border border-[var(--color-line)] text-[var(--color-red)] focus:ring-[var(--color-red)]">
                        <span>Active</span>
                    </label>
                    <label class="flex items-center px-2 py-0.5 rounded bg-[var(--color-paper-dim)] text-xs font-medium text-[var(--color-steel)] cursor-pointer">
                        <input type="radio" name="is_active" value="0" {{ ! $supplier->is_active ? 'checked' : '' }} class="rounded bg-white border border-[var(--color-line)] text-[var(--color-red)] focus:ring-[var(--color-red)]">
                        <span>Inactive</span>
                    </label>
                </div>
            </div>
        </div>
    </div>

    {{-- Actions --}}
    <div class="flex justify-end gap-3 pt-4 border-t border-[var(--color-line)]">
        <a href="{{ route('admin.erp.purchasing.suppliers.show', $supplier) }}" class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-6 py-2.5 rounded-lg font-medium transition-colors">
            Cancel
        </a>
        <button type="submit" class="bg-[var(--color-red)] hover:bg-[var(--color-red)]/90 text-white px-6 py-2.5 rounded-lg font-medium transition-colors flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            Update Supplier
        </button>
    </div>
</form>

@endsection
