@extends('layouts.admin')

@section('title', 'Journal Entries')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Journal Entries</h1>
        <p class="text-[var(--color-steel)] mt-1">Manage journal entries</p>
    </div>
    <a href="{{ route('admin.erp.accounting.journal-entries.create') }}"
       class="bg-[var(--color-red)] hover:bg-[var(--color-red)]/90 text-white px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        New Journal Entry
    </a>
</div>

{{-- Filters --}}
<div class="bg-white rounded-xl border border-[var(--color-line)] p-4 mb-6">
    <form method="GET" class="flex flex-wrap gap-4">
        <div class="flex-1 min-w-[200px]">
            <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Company</label>
            <select name="company_id" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                <option value="">All Companies</option>
                @foreach($companies as $company)
                    <option value="{{ $company->_id }}" {{ request('company_id') == $company->_id ? 'selected' : '' }}>
                        {{ $company->name }}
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
            <a href="{{ route('admin.erp.accounting.journal-entries.index') }}" class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors">
                Clear
            </a>
        </div>
    </form>
</div>

{{-- Journal Entries Table --}}
<div class="bg-white rounded-xl border border-[var(--color-line)] overflow-hidden">
    @if($journalEntries->isEmpty())
        <div class="p-12 text-center">
            <svg class="w-16 h-16 mx-auto text-[var(--color-gray)] mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            <h3 class="text-lg font-medium text-[var(--color-ink)] mb-1">No Journal Entries</h3>
            <p class="text-[var(--color-steel)] mb-4">Create a journal entry to record financial transactions.</p>
            <a href="{{ route('admin.erp.accounting.journal-entries.create') }}" class="inline-flex items-center gap-2 bg-[var(--color-red)] hover:bg-[var(--color-red)]/90 text-white px-4 py-2 rounded-lg font-medium transition-colors">
                Create Journal Entry
            </a>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-[var(--color-paper-dim)] border-b border-[var(--color-line)]">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Date</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Reference</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Status</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Memo</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--color-line)]">
                    @foreach($journalEntries as $je)
                        <tr class="hover:bg-[var(--color-paper-dim)] transition-colors">
                            <td class="px-4 py-3 text-[var(--color-steel)]">{{ $je->entry_date?->format('d/m/Y') }}</td>
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.erp.accounting.journal-entries.show', $je) }}" class="font-medium text-[var(--color-ink)] hover:underline">
                                    {{ $je->ref_type }}
                                </a>
                                @if($je->ref_id)
                                    <div class="text-xs font-mono text-[var(--color-steel)]">{{ $je->ref_id }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                    @php
                                        $colors = [
                                            'draft' => 'bg-[var(--color-paper-dim)] text-[var(--color-steel)]',
                                            'posted' => 'bg-[var(--color-sale)]/30 text-[var(--color-sale)]',
                                            'reversed' => 'bg-[var(--color-red)]/30 text-[var(--color-red)]',
                                        ];
                                    @endphp
                                    {{ $colors[$je->status] ?? 'bg-[var(--color-paper-dim)] text-[var(--color-steel)]' }}">
                                    {{ ucfirst($je->status) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-[var(--color-steel)] max-w-xs truncate">{{ $je->memo ?? '-' }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.erp.accounting.journal-entries.show', $je) }}"
                                       class="text-[var(--color-steel)] hover:text-[var(--color-ink)] transition-colors"
                                       title="View">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                    </a>
                                    @if($je->status === 'draft')
                                        <a href="{{ route('admin.erp.accounting.journal-entries.edit', $je) }}"
                                           class="text-[var(--color-steel)] hover:text-[var(--color-ink)] transition-colors"
                                           title="Edit">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5M18.49 4.49l-3.53 3.53M12 12l-3.53 3.53M15 9l3.53 3.53M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                        </a>
                                        <form method="POST" action="{{ route('admin.erp.accounting.journal-entries.post', $je) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="text-[var(--color-steel)] hover:text-[var(--color-sale)] transition-colors" title="Post" onclick="return confirm('Post this journal entry?')">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                                </svg>
                                            </button>
                                        </form>
                                    @elseif($je->status === 'posted')
                                        <form method="POST" action="{{ route('admin.erp.accounting.journal-entries.reverse', $je) }}" class="inline">
                                            @csrf
                                            <input type="date" name="reversal_date" value="{{ now()->format('Y-m-d') }}" class="hidden">
                                            <button type="submit" class="text-[var(--color-steel)] hover:text-[var(--color-red)] transition-colors" title="Reverse" onclick="return confirm('Reverse this journal entry? This will create a reversal entry.')">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                                </svg>
                                            </button>
                                        </form>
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
            {{ $journalEntries->links() }}
        </div>
    @endif
</div>

@endsection
