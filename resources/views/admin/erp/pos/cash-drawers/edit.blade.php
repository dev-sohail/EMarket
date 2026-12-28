@extends('layouts.admin')

@section('title', 'Edit Cash Drawer')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Edit Cash Drawer</h1>
        <p class="text-[var(--color-steel)] mt-1">Drawer {{ $cashDrawer->getKey() }}</p>
    </div>
    <a href="{{ route('admin.erp.pos.cash-drawers.show', $cashDrawer) }}"
       class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Back to Details
    </a>
</div>

<form method="POST" action="{{ route('admin.erp.pos.cash-drawers.update', $cashDrawer) }}" class="space-y-6">
    @csrf
    @method('PUT')

    <div class="bg-white rounded-xl border border-[var(--color-line)] p-6">
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Cash Drawer Details</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Shift</label>
                <select name="pos_shift_id" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    @foreach($shifts as $shift)
                        <option value="{{ $shift->_id }}" {{ $cashDrawer->pos_shift_id == $shift->_id ? 'selected' : '' }}>
                            {{ $shift->_id }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Denomination</label>
                <input type="text" name="denomination" value="{{ old('denomination', $cashDrawer->denomination) }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Count</label>
                <input type="number" name="count" step="1" min="0" value="{{ old('count', $cashDrawer->count) }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Amount</label>
                <input type="number" name="amount" step="0.01" min="0" value="{{ old('amount', $cashDrawer->amount) }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
        </div>
    </div>

    <div class="flex justify-end gap-3 pt-4 border-t border-[var(--color-line)]">
        <a href="{{ route('admin.erp.pos.cash-drawers.show', $cashDrawer) }}" class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-6 py-2.5 rounded-lg font-medium transition-colors">Cancel</a>
        <button type="submit" class="bg-[var(--color-red)] hover:bg-[var(--color-red)]/90 text-white px-6 py-2.5 rounded-lg font-medium transition-colors flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            Update Cash Drawer
        </button>
    </div>
</form>

@endsection
