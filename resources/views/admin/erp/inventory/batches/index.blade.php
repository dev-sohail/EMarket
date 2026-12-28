@extends('layouts.admin')

@section('title', 'Batches')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Batches</h1>
        <p class="text-[var(--color-steel)] mt-1">Manage product batches with expiry tracking</p>
    </div>
    <div class="flex items-center gap-2">
        <a href="{{ route('admin.erp.inventory.batches.expiring') }}"
           class="bg-[var(--color-amber)] hover:bg-[var(--color-amber)] text-white px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            Expiring Soon
        </a>
        <a href="{{ route('admin.erp.inventory.batches.create') }}"
           class="bg-[var(--color-red)] hover:bg-[var(--color-red)]/90 text-white px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            New Batch
        </a>
    </div>
</div>

{{-- Filters --}}
<div class="bg-white rounded-xl border border-[var(--color-line)] p-4 mb-6">
    <form method="GET" class="flex flex-wrap gap-4">
        <div class="flex-1 min-w-[200px]">
            <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Product</label>
            <select name="product_id" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                <option value="">All Products</option>
                @foreach($products as $product)
                    <option value="{{ $product->_id }}" {{ request('product_id') == $product->_id ? 'selected' : '' }}>
                        {{ $product->name }} ({{ $product->sku }})
                    </option>
                @endforeach
            </select>
        </div>
        <div class="flex-1 min-w-[150px]">
            <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Location</label>
            <select name="location_id" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                <option value="">All Locations</option>
                @foreach($locations as $location)
                    <option value="{{ $location->_id }}" {{ request('location_id') == $location->_id ? 'selected' : '' }}>
                        {{ $location->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="flex-1 min-w-[150px]">
            <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Batch Number</label>
            <input type="text" name="batch_number" value="{{ request('batch_number') }}" placeholder="Search batch..." class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
        </div>
        <div class="flex-1 min-w-[150px]">
            <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Expiry From</label>
            <input type="date" name="expiry_from" value="{{ request('expiry_from') }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
        </div>
        <div class="flex-1 min-w-[150px]">
            <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Expiry To</label>
            <input type="date" name="expiry_to" value="{{ request('expiry_to') }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="bg-[var(--color-red)] hover:bg-[var(--color-red)]/90 text-white px-4 py-2 rounded-lg font-medium transition-colors">
                Filter
            </button>
            <a href="{{ route('admin.erp.inventory.batches.index') }}" class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors">
                Clear
            </a>
        </div>
    </form>
</div>

{{-- Batches Table --}}
<div class="bg-white rounded-xl border border-[var(--color-line)] overflow-hidden">
    @if($batches->isEmpty())
        <div class="p-12 text-center">
            <svg class="w-16 h-16 mx-auto text-[var(--color-gray)] mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
            </svg>
            <h3 class="text-lg font-medium text-[var(--color-ink)] mb-1">No Batches</h3>
            <p class="text-[var(--color-steel)] mb-4">Create a batch to track product expiry and cost.</p>
            <a href="{{ route('admin.erp.inventory.batches.create') }}" class="inline-flex items-center gap-2 bg-[var(--color-red)] hover:bg-[var(--color-red)]/90 text-white px-4 py-2 rounded-lg font-medium transition-colors">
                Create Batch
            </a>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-[var(--color-paper-dim)] border-b border-[var(--color-line)]">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Batch Number</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Product</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Location</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Quantity</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Cost Price</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Expiry Date</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Received Date</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--color-line)]">
                    @foreach($batches as $batch)
                        <tr class="hover:bg-[var(--color-paper-dim)] transition-colors">
                            <td class="px-4 py-3 font-mono text-[var(--color-ink)]">{{ $batch->batch_number }}</td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-[var(--color-ink)]">{{ $batch->product->name ?? 'N/A' }}</div>
                                <div class="text-sm text-[var(--color-steel)]">{{ $batch->product->sku }}</div>
                            </td>
                            <td class="px-4 py-3">{{ $batch->location->name ?? 'N/A' }}</td>
                            <td class="px-4 py-3 font-mono text-[var(--color-ink)] text-right">{{ number_format($batch->quantity, 2) }}</td>
                            <td class="px-4 py-3 font-mono text-[var(--color-ink)] text-right">{{ $batch->company->currency ?? 'PKR' }} {{ number_format($batch->cost_price, 2) }}</td>
                            <td class="px-4 py-3">
                                @if($batch->expiry_date)
                                    <span class="{{ $batch->expiry_date->isPast() ? 'text-[var(--color-red)]' : ($batch->expiry_date->diffInDays(now()) <= 30 ? 'text-[var(--color-amber-light)]' : 'text-[var(--color-steel)]') }}">
                                        {{ $batch->expiry_date->format('d/m/Y') }}
                                        @if($batch->expiry_date->isPast())
                                            <span class="ml-1 text-xs bg-[var(--color-red)]/30 text-[var(--color-red)] px-1.5 py-0.5 rounded">EXPIRED</span>
                                        @elseif($batch->expiry_date->diffInDays(now()) <= 30)
                                            <span class="ml-1 text-xs bg-[var(--color-amber)]/30 text-[var(--color-amber-light)] px-1.5 py-0.5 rounded">EXPIRING</span>
                                        @endif
                                    </span>
                                @else
                                    <span class="text-[var(--color-steel)]">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-[var(--color-steel)]">{{ $batch->received_date?->format('d/m/Y') }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('admin.erp.inventory.batches.show', $batch) }}"
                                   class="text-[var(--color-steel)] hover:text-[var(--color-ink)] transition-colors"
                                   title="View">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                </a>
                                @if($batch->quantity > 0)
                                    <a href="{{ route('admin.erp.inventory.batches.edit', $batch) }}"
                                       class="text-[var(--color-steel)] hover:text-[var(--color-ink)] transition-colors"
                                       title="Edit">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5M18.49 4.49l-3.53 3.53M12 12l-3.53 3.53M15 9l3.53 3.53M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="px-4 py-3 border-t border-[var(--color-line)]">
            {{ $batches->links() }}
        </div>
    @endif
</div>

@endsection
