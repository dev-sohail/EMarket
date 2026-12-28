@extends('layouts.admin')

@section('title', 'Trust Benefits')

@section('header')
<div class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Trust Benefits</h1>
        <p class="text-sm text-[var(--color-steel)] mt-1">Manage trust badges displayed on the homepage.</p>
    </div>
    <div class="flex items-center gap-2">
        <a href="{{ route('admin.trust-benefits.settings') }}" class="bg-[var(--color-paper-dim)] text-[var(--color-ink-soft)] px-4 py-2 rounded-lg text-sm font-medium hover:bg-[var(--color-line)] transition flex items-center gap-2">
            <i class="fa-solid fa-gear mr-2"></i> Settings
        </a>
        <a href="{{ route('admin.trust-benefits.create') }}" class="bg-[var(--color-red)] text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-[var(--color-red-dark)] transition flex items-center gap-2">
            <i class="fa-solid fa-plus mr-2"></i> Add Benefit
        </a>
    </div>
</div>
@endsection

@section('content')
<div class="bg-[var(--color-paper)] rounded-lg border overflow-hidden">
    <form method="GET" class="p-4 border-b flex flex-wrap gap-4 items-end">
        <div class="flex-1 min-w-[200px]">
            <label class="sr-only" for="search">Search</label>
            <input type="text" name="q" id="search" value="{{ request('q') }}" placeholder="Search by title..." class="w-full border rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
        </div>
        <div class="min-w-[150px]">
            <select name="status" class="w-full border rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
                <option value="">All Status</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
            </select>
        </div>
        <button type="submit" class="bg-[var(--color-red)] text-white px-4 py-2.5 rounded-lg font-medium hover:bg-[var(--color-red-dark)]">Filter</button>
        <a href="{{ route('admin.trust-benefits.index') }}" class="text-[var(--color-ink-soft)] hover:text-[var(--color-ink)]">Clear</a>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-[var(--color-paper-dim)]">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Icon</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Title</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Description</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Status</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Sort Order</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[var(--color-line)]" data-sortable="true" data-url="{{ route('admin.trust-benefits.reorder') }}">
                @forelse ($trustBenefits as $benefit)
                    <tr class="hover:bg-[var(--color-paper-dim)] transition" data-id="{{ $benefit->_id }}">
                        <td class="px-4 py-3">
                            <i class="{{ $benefit->icon }} text-2xl text-[var(--color-red)]"></i>
                        </td>
                        <td class="px-4 py-3 font-medium text-[var(--color-ink)]">{{ $benefit->title }}</td>
                        <td class="px-4 py-3 text-[var(--color-ink-soft)] max-w-xs truncate">{{ $benefit->description }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex px-2 py-1 text-xs font-medium rounded-full {{ $benefit->is_active ? 'bg-[var(--color-sale)]/10 text-[var(--color-sale)]' : 'bg-[var(--color-paper-dim)] text-[var(--color-ink)]' }}">
                                {{ $benefit->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-[var(--color-ink-soft)]">{{ $benefit->sort_order }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2">
                                <a href="{{ route('admin.trust-benefits.edit', $benefit) }}" class="text-[var(--color-ink-soft)] hover:text-[var(--color-red)]" title="Edit">
                                    <i class="fa-solid fa-pencil"></i>
                                </a>
                                <form method="POST" action="{{ route('admin.trust-benefits.toggle', $benefit) }}" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="text-[var(--color-ink-soft)] hover:text-[var(--color-red)]" title="{{ $benefit->is_active ? 'Deactivate' : 'Activate' }}">
                                        <i class="fa-solid {{ $benefit->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.trust-benefits.destroy', $benefit) }}" class="inline" onsubmit="return confirm('Delete this trust benefit?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[var(--color-ink-soft)] hover:text-[var(--color-red)]" title="Delete">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-[var(--color-steel)]">No trust benefits found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="p-4 border-t flex flex-wrap items-center justify-between gap-4">
        <div class="text-sm text-[var(--color-steel)]">
            Showing {{ $trustBenefits->firstItem() }} to {{ $trustBenefits->lastItem() }} of {{ $trustBenefits->total() }} results
        </div>
        <div>{{ $trustBenefits->links() }}</div>
    </div>
</div>
@endsection