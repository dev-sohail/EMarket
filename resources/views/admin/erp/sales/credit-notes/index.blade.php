@extends('layouts.admin')

@section('title', 'Credit Notes')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Credit Notes</h1>
        <p class="text-[var(--color-steel)] mt-1">Manage credit notes for returns and adjustments</p>
    </div>
    <a href="{{ route('admin.erp.sales.credit-notes.create') }}"
       class="bg-[var(--color-red)] hover:bg-[var(--color-red)]/90 text-white px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        New Credit Note
    </a>
</div>

{{-- Filters --}}
<div class="bg-white rounded-xl border border-[var(--color-line)] p-4 mb-6">
    <form method="GET" class="flex flex-wrap gap-4">
        <div class="flex-1 min-w-[200px]">
            <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Customer</label>
            <select name="customer_id" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                <option value="">All Customers</option>
                @foreach($customers as $customer)
                    <option value="{{ $customer->_id }}" {{ request('customer_id') == $customer->_id ? 'selected' : '' }}>
                        {{ $customer->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="flex-1 min-w-[150px]">
            <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Status</label>
            <select name="status" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                <option value="">All Statuses</option>
                @foreach($statuses as $status)
                    <option value="{{ $status }}" {{ request('status') == $status ? 'selected' : '' }}>
                        {{ ucfirst($status) }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="flex-1 min-w-[150px]">
            <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Date From</label>
            <input type="date" name="date_from" value="{{ request('date_from') }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
        </div>
        <div class="flex-1 min-w-[150px]">
            <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Date To</label>
            <input type="date" name="date_to" value="{{ request('date_to') }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="bg-[var(--color-red)] hover:bg-[var(--color-red)]/90 text-white px-4 py-2 rounded-lg font-medium transition-colors">
                Filter
            </button>
            <a href="{{ route('admin.erp.sales.credit-notes.index') }}" class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors">
                Clear
            </a>
        </div>
    </form>
</div>

{{-- Credit Notes Table --}}
<div class="bg-white rounded-xl border border-[var(--color-line)] overflow-hidden">
    @if($creditNotes->isEmpty())
        <div class="p-12 text-center">
            <svg class="w-16 h-16 mx-auto text-[var(--color-gray)] mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            <h3 class="text-lg font-medium text-[var(--color-ink)] mb-1">No Credit Notes</h3>
            <p class="text-[var(--color-steel)] mb-4">Create a credit note for returns or adjustments.</p>
            <a href="{{ route('admin.erp.sales.credit-notes.create') }}" class="inline-flex items-center gap-2 bg-[var(--color-red)] hover:bg-[var(--color-red)]/90 text-white px-4 py-2 rounded-lg font-medium transition-colors">
                Create Credit Note
            </a>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-[var(--color-paper-dim)] border-b border-[var(--color-line)]">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Credit Note Number</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Customer</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Invoice</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Credit Date</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Reason</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Status</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Total Amount</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--color-line)]">
                    @foreach($creditNotes as $cn)
                        <tr class="hover:bg-[var(--color-paper-dim)] transition-colors">
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.erp.sales.credit-notes.show', $cn) }}" class="font-mono text-[var(--color-ink)] hover:underline">
                                    {{ $cn->credit_number }}
                                </a>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-[var(--color-ink)]">{{ $cn->invoice->customer->name ?? 'N/A' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.erp.sales.invoices.show', $cn->invoice) }}" class="text-[var(--color-ink)] hover:underline">
                                    {{ $cn->invoice->invoice_number ?? 'N/A' }}
                                </a>
                            </td>
                            <td class="px-4 py-3 text-[var(--color-steel)]">{{ $cn->credit_date?->format('d/m/Y') }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-[var(--color-paper-dim)] text-[var(--color-steel)]">
                                    {{ ucfirst(str_replace('_', ' ', $cn->reason)) }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                    @php
                                        $colors = [
                                            'draft' => 'bg-[var(--color-paper-dim)] text-[var(--color-steel)]',
                                            'issued' => 'bg-[var(--color-blue)]/30 text-[var(--color-blue-light)]',
                                            'applied' => 'bg-[var(--color-sale)]/30 text-[var(--color-sale)]',
                                            'cancelled' => 'bg-[var(--color-red)]/30 text-[var(--color-red)]',
                                        ];
                                    @endphp
                                    {{ $colors[$cn->status] ?? 'bg-[var(--color-paper-dim)] text-[var(--color-steel)]' }}">
                                    {{ ucfirst($cn->status) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 font-mono text-[var(--color-ink)] text-right">{{ $cn->currency }} {{ number_format($cn->total_amount, 2) }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.erp.sales.credit-notes.show', $cn) }}"
                                       class="text-[var(--color-steel)] hover:text-[var(--color-ink)] transition-colors"
                                       title="View">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                    </a>
                                    @if($cn->status === 'draft')
                                        <a href="{{ route('admin.erp.sales.credit-notes.edit', $cn) }}"
                                           class="text-[var(--color-steel)] hover:text-[var(--color-ink)] transition-colors"
                                           title="Edit">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5M18.49 4.49l-3.53 3.53M12 12l-3.53 3.53M15 9l3.53 3.53M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="px-4 py-3 border-t border-[var(--color-line)]">
            {{ $creditNotes->links() }}
        </div>
    @endif
</div>

@endsection
