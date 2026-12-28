@extends('layouts.admin')

@section('title', 'Trial Balance by Type')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Trial Balance by Type</h1>
        <p class="text-[var(--color-steel)] mt-1">Grouped by account type</p>
    </div>
    <a href="{{ route('admin.erp.accounting.trial-balance.index') }}"
       class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Back to Trial Balance
    </a>
</div>

<div class="bg-white rounded-xl border border-[var(--color-line)] p-6">
    <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Trial Balance by Account Type</h2>
    <div class="space-y-6">
        @php
            $grouped = $accounts->groupBy('account_type');
            $types = ['asset', 'liability', 'equity', 'income', 'expense', 'cost_of_goods_sold'];
        @endphp

        @foreach($types as $type)
            @php $group = $grouped->get($type); @endphp
            @if($group && $group->isNotEmpty())
                <div>
                    <h3 class="text-[var(--color-ink)] font-semibold text-sm uppercase tracking-wider mb-2">{{ ucfirst(str_replace('_', ' ', $type)) }}</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-[var(--color-paper-dim)] border-b border-[var(--color-line)]">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Account Code</th>
                                    <th class="px-4 py-2 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Account Name</th>
                                    <th class="px-4 py-2 text-right text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Debit</th>
                                    <th class="px-4 py-2 text-right text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Credit</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[var(--color-line)]">
                                @foreach($group as $account)
                                    <tr class="hover:bg-[var(--color-paper-dim)] transition-colors">
                                        <td class="px-4 py-2 font-mono text-[var(--color-ink)]">{{ $account->account_code }}</td>
                                        <td class="px-4 py-2 font-medium text-[var(--color-ink)]">{{ $account->account_name }}</td>
                                        <td class="px-4 py-2 font-mono text-[var(--color-ink)] text-right">{{ number_format($account->total_debits ?? 0, 2) }}</td>
                                        <td class="px-4 py-2 font-mono text-[var(--color-ink)] text-right">{{ number_format($account->total_credits ?? 0, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        @endforeach
    </div>
</div>
</div>

@endsection
