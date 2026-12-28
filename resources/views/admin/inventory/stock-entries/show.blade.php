@extends('layouts.admin')

@section('title', 'Stock Entry '.$entry->entry_number)

@section('header')
<div class="flex items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">{{ $entry->entry_number }}</h1>
        <p class="text-sm text-[var(--color-steel)] mt-1">Posted {{ $entry->created_at?->format('M d, Y H:i') }}</p>
    </div>
    <a href="{{ route('admin.inventory.stock-entries.index') }}" class="text-[var(--color-steel)] hover:text-[var(--color-ink)] text-sm">Back to Entries</a>
</div>
@endsection

@section('content')
<div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-[var(--color-paper)] rounded-lg border hairline p-6">
        <h2 class="font-display font-semibold text-lg mb-4">Entry details</h2>
        <dl class="grid sm:grid-cols-2 gap-4 text-sm">
            <div><dt class="text-[var(--color-steel)]">Type</dt><dd class="font-medium capitalize">{{ $entry->type }}</dd></div>
            <div><dt class="text-[var(--color-steel)]">Quantity</dt><dd class="font-display font-semibold">{{ $entry->quantity > 0 ? '+' : '' }}{{ $entry->quantity }}</dd></div>
            <div><dt class="text-[var(--color-steel)]">Product</dt><dd class="font-medium">{{ $entry->product?->name ?? '—' }}</dd></div>
            <div><dt class="text-[var(--color-steel)]">Variant</dt><dd>{{ $entry->variant?->name ?? 'Product-level' }}</dd></div>
            <div><dt class="text-[var(--color-steel)]">Lot</dt><dd class="font-mono">{{ $entry->lot?->lot_number ?? '—' }}</dd></div>
            <div><dt class="text-[var(--color-steel)]">Unit cost</dt><dd class="price">{{ number_format((float) $entry->unit_cost, 2) }}</dd></div>
            <div><dt class="text-[var(--color-steel)]">Entry date</dt><dd>{{ $entry->entry_date?->format('Y-m-d') }}</dd></div>
            <div><dt class="text-[var(--color-steel)]">Reference</dt><dd>{{ $entry->reference ?: '—' }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-[var(--color-steel)]">Notes</dt><dd>{{ $entry->notes ?: '—' }}</dd></div>
        </dl>
    </div>

    <div class="bg-[var(--color-paper)] rounded-lg border hairline p-6">
        <h2 class="font-display font-semibold text-lg mb-4">Lot balance</h2>
        @if($entry->lot)
            <div class="text-4xl font-display font-bold">{{ $entry->lot->quantity }}</div>
            <p class="text-sm text-[var(--color-steel)] mt-1">{{ $entry->lot->lot_number }}</p>
            <p class="text-xs text-[var(--color-steel)] mt-4">Expiry: {{ $entry->lot->expiry_date?->format('Y-m-d') ?? 'Not set' }}</p>
        @else
            <p class="text-sm text-[var(--color-steel)]">No lot linked to this entry.</p>
        @endif
    </div>

    <div class="lg:col-span-3 bg-[var(--color-paper)] rounded-lg border hairline p-6">
        <div class="flex items-center justify-between gap-4 mb-4">
            <h2 class="font-display font-semibold text-lg">History for this lot</h2>
            @if($entry->lot)
                <a href="{{ route('admin.inventory.stock-entries.index', ['lot' => $entry->lot->lot_number]) }}"
                   class="text-sm text-[var(--color-red)] hover:underline">Filter ledger by this lot</a>
            @endif
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-left text-xs uppercase tracking-wider text-[var(--color-steel)]">
                    <tr><th class="py-2 pr-4">Entry</th><th class="py-2 pr-4">Type</th><th class="py-2 pr-4 text-right">Qty</th><th class="py-2">Date</th></tr>
                </thead>
                <tbody class="divide-y divide-[var(--color-line)]">
                    @forelse($lotEntries as $lotEntry)
                        <tr>
                            <td class="py-2 pr-4 font-mono text-xs">{{ $lotEntry->entry_number }}</td>
                            <td class="py-2 pr-4 capitalize">{{ $lotEntry->type }}</td>
                            <td class="py-2 pr-4 text-right">{{ $lotEntry->quantity > 0 ? '+' : '' }}{{ $lotEntry->quantity }}</td>
                            <td class="py-2 text-[var(--color-steel)]">{{ $lotEntry->entry_date?->format('Y-m-d') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-6 text-center text-[var(--color-steel)]">No linked history.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
