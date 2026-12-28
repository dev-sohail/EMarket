@extends('layouts.admin')

@section('title', 'Lots')

@section('header')
<div class="flex items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Lots</h1>
        <p class="text-sm text-[var(--color-steel)] mt-1">Current on-hand balance for every tracked lot or batch.</p>
    </div>
    <a href="{{ route('admin.inventory.stock-entries.create') }}" class="btn btn-primary">Post Stock</a>
</div>
@endsection

@section('content')
<div class="bg-[var(--color-paper)] rounded-lg border hairline">
    <form method="GET" class="p-4 border-b hairline flex flex-wrap gap-3">
        <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="Lot number, product, supplier or location"
               class="flex-1 min-w-56 border hairline rounded-lg px-4 py-2 text-sm focus:ring-2 focus:ring-[var(--color-red)]">
        <select name="status" class="border hairline rounded-lg px-4 py-2 text-sm">
            <option value="">All statuses</option>
            <option value="active" @selected($filters['status'] === 'active')>Active</option>
            <option value="depleted" @selected($filters['status'] === 'depleted')>Depleted</option>
        </select>
        <button type="submit" class="btn btn-dark">Filter</button>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-[var(--color-paper-dim)] text-left text-xs uppercase tracking-wider text-[var(--color-steel)]">
                <tr>
                    <th class="px-4 py-3">Lot</th>
                    <th class="px-4 py-3">Product</th>
                    <th class="px-4 py-3">Variant</th>
                    <th class="px-4 py-3 text-right">On hand</th>
                    <th class="px-4 py-3 text-right">Unit cost</th>
                    <th class="px-4 py-3">Received</th>
                    <th class="px-4 py-3">Expiry</th>
                    <th class="px-4 py-3">Supplier / Location</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Manage</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[var(--color-line)]">
                @forelse($lots as $lot)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs">{{ $lot->lot_number }}</td>
                        <td class="px-4 py-3">{{ $lot->product?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-[var(--color-steel)]">{{ $lot->variant?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-right font-display">{{ $lot->quantity }}</td>
                        <td class="px-4 py-3 text-right price">{{ number_format((float) $lot->unit_cost, 2) }}</td>
                        <td class="px-4 py-3 text-[var(--color-steel)]">{{ $lot->received_date?->format('Y-m-d') ?? '—' }}</td>
                        <td class="px-4 py-3 text-[var(--color-steel)]">{{ $lot->expiry_date?->format('Y-m-d') ?? '—' }}</td>
                        <td class="px-4 py-3 text-[var(--color-steel)]">
                            {{ $lot->supplier ?: '—' }}
                            @if($lot->location) <span class="block text-xs">{{ $lot->location }}</span> @endif
                        </td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 rounded bg-[var(--color-paper-dim)] text-xs capitalize">{{ $lot->status }}</span></td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <a href="{{ route('admin.inventory.stock-entries.create', ['product_id' => $lot->product_id, 'variant_id' => $lot->variant_id, 'lot_number' => $lot->lot_number]) }}"
                               class="text-[var(--color-red)] hover:underline text-sm">Post Stock</a>
                            <span class="mx-1 text-[var(--color-line)]">|</span>
                            <a href="{{ route('admin.inventory.stock-entries.index', ['lot' => $lot->lot_number]) }}"
                               class="text-[var(--color-steel)] hover:text-[var(--color-ink)] text-sm">Entries ({{ $lot->entries_count }})</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="px-4 py-10 text-center text-[var(--color-steel)]">No lots recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="p-4">{{ $lots->links() }}</div>
</div>
@endsection
