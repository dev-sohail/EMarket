@extends('layouts.admin')

@section('title', 'Stock Imports')

@section('header')
<div class="flex items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Stock Imports</h1>
        <p class="text-sm text-[var(--color-steel)] mt-1">Stage CSV stock files, review every row, then post them to the ledger.</p>
    </div>
    <a href="{{ route('admin.inventory.imports.create') }}" class="btn btn-primary">New Import</a>
</div>
@endsection

@section('content')
<div class="bg-[var(--color-paper)] rounded-lg border hairline overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-[var(--color-paper-dim)] text-left text-xs uppercase tracking-wider text-[var(--color-steel)]">
            <tr>
                <th class="px-4 py-3">Batch</th>
                <th class="px-4 py-3">File</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Rows</th>
                <th class="px-4 py-3 text-right">Posted</th>
                <th class="px-4 py-3 text-right">Errors</th>
                <th class="px-4 py-3">Created</th>
                <th class="px-4 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-[var(--color-line)]">
            @forelse($imports as $import)
                <tr>
                    <td class="px-4 py-3 font-mono text-xs">{{ $import->batch_number }}</td>
                    <td class="px-4 py-3">{{ $import->file_name }}</td>
                    <td class="px-4 py-3"><span class="px-2 py-0.5 rounded text-xs capitalize bg-[var(--color-paper-dim)]">{{ $import->status }}</span></td>
                    <td class="px-4 py-3 text-right">{{ $import->total_rows }}</td>
                    <td class="px-4 py-3 text-right">{{ $import->processed_rows }}</td>
                    <td class="px-4 py-3 text-right {{ $import->failed_rows > 0 ? 'text-[var(--color-red)]' : '' }}">{{ $import->failed_rows }}</td>
                    <td class="px-4 py-3 text-[var(--color-steel)]">{{ $import->created_at?->format('Y-m-d H:i') }}</td>
                    <td class="px-4 py-3 text-right"><a href="{{ route('admin.inventory.imports.show', $import) }}" class="text-[var(--color-red)] hover:underline text-sm">Review</a></td>
                </tr>
            @empty
                <tr><td colspan="8" class="px-4 py-10 text-center text-[var(--color-steel)]">No imports yet.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="p-4">{{ $imports->links() }}</div>
</div>
@endsection
