@extends('layouts.admin')

@section('title', 'Expiring Batches')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Expiring Batches</h1>
        <p class="text-[var(--color-steel)] mt-1">Batches approaching expiry date</p>
    </div>
    <a href="{{ route('admin.erp.inventory.batches.index') }}"
       class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Back to List
    </a>
</div>

<div class="bg-white rounded-xl border border-[var(--color-line)] overflow-hidden">
    @if($batches->isEmpty())
        <div class="p-12 text-center">
            <svg class="w-16 h-16 mx-auto text-[var(--color-sale)] mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <h3 class="text-lg font-medium text-[var(--color-ink)] mb-1">No Expiring Batches</h3>
            <p class="text-[var(--color-steel)] mb-4">No batches are due to expire soon.</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-[var(--color-paper-dim)] border-b border-[var(--color-line)]">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Batch Number</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Product</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Expiry Date</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Days Remaining</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Unit Cost</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--color-line)]">
                    @foreach($batches as $batch)
                        <tr class="hover:bg-[var(--color-paper-dim)] transition-colors">
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.erp.inventory.batches.show', $batch) }}" class="font-mono text-[var(--color-ink)] hover:underline">
                                    {{ $batch->batch_number }}
                                </a>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-[var(--color-ink)]">{{ $batch->product->name ?? 'N/A' }}</div>
                            </td>
                            <td class="px-4 py-3 text-[var(--color-steel)]">{{ $batch->expiry_date?->format('d/m/Y') }}</td>
                            <td class="px-4 py-3 font-mono text-[var(--color-red)]">{{ $batch->days_until_expiry ?? 'N/A' }}</td>
                            <td class="px-4 py-3 font-mono text-[var(--color-ink)] text-right">{{ number_format($batch->unit_cost ?? 0, 2) }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.erp.inventory.batches.show', $batch) }}" class="text-[var(--color-steel)] hover:text-[var(--color-ink)] transition-colors" title="View">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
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
            {{ $batches->links() }}
        </div>
    @endif
</div>

@endsection
