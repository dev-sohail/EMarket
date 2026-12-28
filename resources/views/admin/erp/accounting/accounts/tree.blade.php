@extends('layouts.admin')

@section('title', 'Account Tree')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Account Tree</h1>
        <p class="text-[var(--color-steel)] mt-1">View all accounts in hierarchical structure</p>
    </div>
    <a href="{{ route('admin.erp.accounting.accounts.index') }}"
       class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Back to List
    </a>
</div>

<div class="bg-white rounded-xl border border-[var(--color-line)] p-6">
    <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Account Structure</h2>
    <div class="space-y-2">
        @php
            $roots = $accounts->filter(function ($account) {
                return $account->parent_id === null;
            });
        @endphp

        @foreach($roots as $root)
            <div class="border-l-2 border-[var(--color-red)] pl-4">
                <div class="font-mono text-[var(--color-ink)] font-medium">{{ $root->account_code }} - {{ $root->account_name }}</div>
                <div class="text-sm text-[var(--color-steel)]">{{ ucfirst($root->type) }}</div>
                @php
                    $children = $accounts->filter(function ($account) use ($root) {
                        return $account->parent_id === $root->_id;
                    });
                @endphp
                @foreach($children as $child)
                    <div class="border-l-2 border-[var(--color-line)] pl-4 mt-2">
                        <div class="font-mono text-[var(--color-ink)]">{{ $child->account_code }} - {{ $child->account_name }}</div>
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
</div>
</div>

@endsection
