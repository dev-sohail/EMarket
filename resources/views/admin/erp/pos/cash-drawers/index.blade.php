@extends('layouts.admin')

@section('title', 'Cash Drawers')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Cash Drawers</h1>
        <p class="text-[var(--color-steel)] mt-1">Manage cash drawer operations</p>
    </div>
    <a href="{{ route('admin.erp.pos.cash-drawers.create') }}"
       class="bg-[var(--color-red)] hover:bg-[var(--color-red)]/90 text-white px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        New Cash Drawer
    </a>
</div>

<div class="bg-white rounded-xl border border-[var(--color-line)] overflow-hidden">
    @if($cashDrawers->isEmpty())
        <div class="p-12 text-center">
            <svg class="w-16 h-16 mx-auto text-[var(--color-gray)] mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            <h3 class="text-lg font-medium text-[var(--color-ink)] mb-1">No Cash Drawers</h3>
            <p class="text-[var(--color-steel)] mb-4">Create a cash drawer to get started.</p>
            <a href="{{ route('admin.erp.pos.cash-drawers.create') }}" class="inline-flex items-center gap-2 bg-[var(--color-red)] hover:bg-[var(--color-red)]/90 text-white px-4 py-2 rounded-lg font-medium transition-colors">
                Create Cash Drawer
            </a>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-[var(--color-paper-dim)] border-b border-[var(--color-line)]">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Shift</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Denomination</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Count</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Amount</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Status</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--color-line)]">
                    @foreach($cashDrawers as $drawer)
                        <tr class="hover:bg-[var(--color-paper-dim)] transition-colors">
                            <td class="px-4 py-3 text-[var(--color-steel)]">{{ $drawer->posShift?->_id ?? 'N/A' }}</td>
                            <td class="px-4 py-3">{{ $drawer->denomination ?? '-' }}</td>
                            <td class="px-4 py-3 font-mono">{{ $drawer->count ?? 0 }}</td>
                            <td class="px-4 py-3 font-mono text-[var(--color-ink)]">{{ number_format($drawer->amount, 2) }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                    @php
                                        $colors = [
                                            'open' => 'bg-[var(--color-sale)]/30 text-[var(--color-sale)]',
                                            'closed' => 'bg-[var(--color-paper-dim)] text-[var(--color-steel)]',
                                        ];
                                    @endphp
                                    {{ $colors[$drawer->status ?? 'closed'] ?? 'bg-[var(--color-paper-dim)] text-[var(--color-steel)]' }}>
                                    {{ ucfirst($drawer->status ?? 'closed') }}</span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.erp.pos.cash-drawers.show', $drawer) }}"
                                       class="text-[var(--color-steel)] hover:text-[var(--color-ink)] transition-colors"
                                       title="View">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                    </a>
                                    <a href="{{ route('admin.erp.pos.cash-drawers.edit', $drawer) }}"
                                       class="text-[var(--color-steel)] hover:text-[var(--color-ink)] transition-colors"
                                       title="Edit">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5M18.49 4.49l-3.53 3.53M12 12l-3.53 3.53M15 9l3.53 3.53M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                    </a>
                                    <a href="{{ route('admin.erp.pos.cash-drawers.count', $drawer) }}"
                                       class="text-[var(--color-steel)] hover:text-[var(--color-ink)] transition-colors"
                                       title="Count">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                                        </svg>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="px-4 py-3 border-t border-[var(--color-line)]">
            {{ $cashDrawers->links() }}
        </div>
    @endif
</div>
</div>

@endsection
