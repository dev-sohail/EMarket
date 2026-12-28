@extends('layouts.admin')

@section('title', 'Journal Entry Details')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Journal Entry Details</h1>
        <p class="text-[var(--color-steel)] mt-1">{{ $journalEntry->ref_type }}</p>
    </div>
    <div class="flex items-center gap-3">
        <a href="{{ route('admin.erp.accounting.journal-entries.index') }}"
           class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Back
        </a>
        @if($journalEntry->status === 'draft')
            <a href="{{ route('admin.erp.accounting.journal-entries.edit', $journalEntry) }}"
               class="bg-[var(--color-ink)] hover:bg-[var(--color-ink-soft)] text-white px-4 py-2 rounded-lg font-medium transition-colors">Edit</a>
        @endif
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-xl border border-[var(--color-line)] p-6">
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Entry Information</h2>
        <dl class="space-y-3">
            <div>
                <dt class="text-sm font-medium text-[var(--color-steel)]">Reference Type</dt>
                <dd class="font-medium text-[var(--color-ink)]">{{ $journalEntry->ref_type }}</dd>
            </div>
            @if($journalEntry->ref_id)
                <div>
                    <dt class="text-sm font-medium text-[var(--color-steel)]">Reference ID</dt>
                    <dd class="font-mono text-[var(--color-ink)]">{{ $journalEntry->ref_id }}</dd>
                </div>
            @endif
            <div>
                <dt class="text-sm font-medium text-[var(--color-steel)]">Date</dt>
                <dd class="text-[var(--color-ink)]">{{ $journalEntry->entry_date?->format('d/m/Y') }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-[var(--color-steel)]">Status</dt>
                <dd>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                        {{ $journalEntry->status === 'posted' ? 'bg-[var(--color-sale)]/30 text-[var(--color-sale)]' : ($journalEntry->status === 'reversed' ? 'bg-[var(--color-red)]/30 text-[var(--color-red)]' : 'bg-[var(--color-paper-dim)] text-[var(--color-steel)]') }}">
                        {{ ucfirst($journalEntry->status) }}
                    </span>
                </dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-[var(--color-steel)]">Company</dt>
                <dd class="text-[var(--color-ink)]">{{ $journalEntry->company->name ?? 'N/A' }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-[var(--color-steel)]">Memo</dt>
                <dd class="text-[var(--color-ink)]">{{ $journalEntry->memo ?? '-' }}</dd>
            </div>
        </dl>
    </div>

    <div class="bg-white rounded-xl border border-[var(--color-line)] p-6 md:col-span-1 lg:col-span-2">
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Entry Lines</h2>
        @if($journalEntry->lines->isEmpty())
            <p class="text-[var(--color-steel)]">No lines.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-[var(--color-steel)] border-b border-[var(--color-line)]">
                        <tr>
                            <th class="text-left py-2 pr-2">Account</th>
                            <th class="text-left py-2 pr-2">Description</th>
                            <th class="text-right py-2 pr-2">Debit</th>
                            <th class="text-right py-2">Credit</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--color-line)]">
                        @foreach($journalEntry->lines as $line)
                            <tr>
                                <td class="py-2 pr-2 text-[var(--color-ink)]">{{ $line->account->code ?? '-' }} - {{ $line->account->name ?? '' }}</td>
                                <td class="py-2 pr-2 text-[var(--color-steel)]">{{ $line->description ?? '-' }}</td>
                                <td class="py-2 pr-2 font-mono text-[var(--color-ink)] text-right">{{ number_format($line->debit, 2) }}</td>
                                <td class="py-2 font-mono text-[var(--color-ink)] text-right">{{ number_format($line->credit, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t border-[var(--color-line)] font-semibold">
                        <tr>
                            <td class="py-2 text-[var(--color-ink)]" colspan="2">Totals</td>
                            <td class="py-2 pr-2 font-mono text-[var(--color-ink)] text-right">{{ number_format($journalEntry->lines->sum('debit'), 2) }}</td>
                            <td class="py-2 font-mono text-[var(--color-ink)] text-right">{{ number_format($journalEntry->lines->sum('credit'), 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>
</div>

@endsection