@extends('layouts.admin')

@section('title', 'Stock Entries')

@section('header')
<div class="flex items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Stock Entries</h1>
        <p class="text-sm text-[var(--color-steel)] mt-1">Immutable lot-aware ledger of every receipt, adjustment and issue.</p>
    </div>
    <a href="{{ route('admin.inventory.stock-entries.create') }}" class="btn btn-primary">New Stock Entry</a>
</div>
@endsection

@section('content')
<div class="bg-[var(--color-paper)] rounded-lg border hairline">
    <form method="GET" class="p-4 border-b hairline flex flex-wrap gap-3">
        <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="Entry #, reference or product"
               class="flex-1 min-w-56 border hairline rounded-lg px-4 py-2 text-sm focus:ring-2 focus:ring-[var(--color-red)]">
        <select name="type" class="border hairline rounded-lg px-4 py-2 text-sm">
            <option value="">All types</option>
            @foreach($types as $type)
                <option value="{{ $type }}" @selected($filters['type'] === $type)>{{ ucfirst($type) }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-dark">Filter</button>
        @if($filters['lot'] !== '')
            <a href="{{ route('admin.inventory.stock-entries.index', ['search' => $filters['search'], 'type' => $filters['type']]) }}"
               class="self-center text-sm text-[var(--color-steel)] hover:text-[var(--color-red)]">Clear lot: {{ $filters['lot'] }} &times;</a>
        @endif
    </form>

    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-[var(--color-paper-dim)] text-left text-xs uppercase tracking-wider text-[var(--color-steel)]">
                <tr>
                    <th class="px-4 py-3">Entry</th>
                    <th class="px-4 py-3">Product</th>
                    <th class="px-4 py-3">Lot</th>
                    <th class="px-4 py-3">Type</th>
                    <th class="px-4 py-3 text-right">Qty</th>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[var(--color-line)]">
                @forelse($entries as $entry)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs">{{ $entry->entry_number }}</td>
                        <td class="px-4 py-3">
                            <div class="font-medium">{{ $entry->product?->name ?? '—' }}</div>
                            @if($entry->variant)
                                <div class="text-xs text-[var(--color-steel)]">{{ $entry->variant->name }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $entry->lot?->lot_number ?? '—' }}</td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 rounded bg-[var(--color-paper-dim)] text-xs">{{ ucfirst($entry->type) }}</span></td>
                        <td class="px-4 py-3 text-right font-display {{ $entry->quantity < 0 ? 'text-[var(--color-red)]' : '' }}">
                            {{ $entry->quantity > 0 ? '+' : '' }}{{ $entry->quantity }}
                        </td>
                        <td class="px-4 py-3 text-[var(--color-steel)]">{{ $entry->entry_date?->format('Y-m-d') }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.inventory.stock-entries.show', $entry) }}" class="text-[var(--color-red)] hover:underline text-sm">View</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-10 text-center text-[var(--color-steel)]">No stock entries yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="p-4">{{ $entries->links() }}</div>
</div>
@endsection
