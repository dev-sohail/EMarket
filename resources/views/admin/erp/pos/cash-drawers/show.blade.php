@extends('layouts.admin')

@section('title', 'Cash Drawer Details')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Cash Drawer Details</h1>
        <p class="text-[var(--color-steel)] mt-1">Drawer {{ $cashDrawer->getKey() }}</p>
    </div>
    <a href="{{ route('admin.erp.pos.cash-drawers.edit', $cashDrawer) }}"
       class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Edit
    </a>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    <div>
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Cash Drawer Information</h2>
        <dl class="space-y-2">
            <dt class="text-sm font-medium text-[var(--color-steel)]">Shift</dt>
            <dd class="text-[var(--color-steel)]">{{ $cashDrawer->posShift?->_id ?? 'N/A' }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Denomination</dt>
            <dd class="text-[var(--color-steel)]">{{ $cashDrawer->denomination ?? 'N/A' }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Count</dt>
            <dd class="font-mono text-[var(--color-ink)]">{{ $cashDrawer->count ?? 0 }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Amount</dt>
            <dd class="font-mono text-[var(--color-ink)]">{{ number_format($cashDrawer->amount ?? 0, 2) }}</dd>
        </dl>
    </div>

    <div>
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4 mt-6">Related Records</h2>
        <dl class="space-y-2">
            <dt class="text-sm font-medium text-[var(--color-steel)]">Shift</dt>
            <dd class="text-[var(--color-steel)]">
                <a href="{{ route('admin.erp.pos.shifts.show', $cashDrawer->pos_shift_id) }}"
                   class="hover:text-[var(--color-ink)]">
                    {{ $cashDrawer->posShift?->_id ?? 'N/A' }}
                </a>
            </dd>
        </dl>
    </div>
</div>

@endsection
