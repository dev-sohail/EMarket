@extends('layouts.admin')

@section('title', 'Stock Import '.$import->batch_number)

@section('header')
<div class="flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">{{ $import->batch_number }}</h1>
        <p class="text-sm text-[var(--color-steel)] mt-1">{{ $import->file_name }} · {{ $import->created_at?->format('M d, Y H:i') }}</p>
    </div>
    <div class="flex items-center gap-3">
        @if($import->status !== 'posted')
            <form method="POST" action="{{ route('admin.inventory.imports.post', $import) }}">
                @csrf
                <button type="submit" class="btn btn-primary">Post to Stock</button>
            </form>
        @endif
        <a href="{{ route('admin.inventory.imports.index') }}" class="text-[var(--color-steel)] hover:text-[var(--color-ink)] text-sm">Back to Imports</a>
    </div>
</div>
@endsection

@section('content')
<div class="grid sm:grid-cols-3 gap-4 mb-6">
    <div class="bg-[var(--color-paper)] border hairline rounded-lg p-4">
        <div class="text-xs uppercase tracking-wider text-[var(--color-steel)]">Rows</div>
        <div class="font-display text-2xl font-bold mt-1">{{ $import->total_rows }}</div>
    </div>
    <div class="bg-[var(--color-paper)] border hairline rounded-lg p-4">
        <div class="text-xs uppercase tracking-wider text-[var(--color-steel)]">Posted</div>
        <div class="font-display text-2xl font-bold mt-1">{{ $import->processed_rows }}</div>
    </div>
    <div class="bg-[var(--color-paper)] border hairline rounded-lg p-4">
        <div class="text-xs uppercase tracking-wider text-[var(--color-steel)]">Errors</div>
        <div class="font-display text-2xl font-bold mt-1 {{ $import->failed_rows > 0 ? 'text-[var(--color-red)]' : '' }}">{{ $import->failed_rows }}</div>
    </div>
</div>

<div class="bg-[var(--color-paper)] border hairline rounded-lg overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-[var(--color-paper-dim)] text-left text-xs uppercase tracking-wider text-[var(--color-steel)]">
            <tr>
                <th class="px-4 py-3">Row</th>
                <th class="px-4 py-3">Product</th>
                <th class="px-4 py-3">Lot</th>
                <th class="px-4 py-3">Type</th>
                <th class="px-4 py-3 text-right">Qty</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3">Message</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-[var(--color-line)]">
            @forelse($import->rows as $row)
                <tr>
                    <td class="px-4 py-3 font-mono text-xs">{{ $row->row_number }}</td>
                    <td class="px-4 py-3">{{ $row->product?->name ?? '—' }}</td>
                    <td class="px-4 py-3 font-mono text-xs">{{ $row->lot_number }}</td>
                    <td class="px-4 py-3 capitalize">{{ $row->type }}</td>
                    <td class="px-4 py-3 text-right">{{ $row->quantity }}</td>
                    <td class="px-4 py-3"><span class="px-2 py-0.5 rounded text-xs capitalize
                        {{ $row->status === 'error' ? 'bg-[var(--color-red)]/10 text-[var(--color-red)]' : 'bg-[var(--color-paper-dim)]' }}">{{ $row->status }}</span></td>
                    <td class="px-4 py-3 text-[var(--color-steel)]">{{ $row->error_message ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-10 text-center text-[var(--color-steel)]">No rows in this import.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
