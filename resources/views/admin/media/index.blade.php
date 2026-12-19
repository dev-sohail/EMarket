@extends('layouts.admin')

@section('title', 'Media Center')

@section('header')
<div class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="font-display text-2xl font-bold text-[var(--color-ink)]">Media Center</h1>
        <p class="text-sm text-[var(--color-steel)] mt-1">Images, videos and documents used across the storefront.</p>
    </div>
    <a href="{{ route('admin.media.create') }}" class="bg-[var(--color-red)] text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-[var(--color-red-dark)] transition flex items-center gap-2">
        <i class="fa-solid fa-plus"></i>
        Add Media
    </a>
</div>
@endsection

@section('content')
@php
    $categoryMeta = [
        'image' => ['label' => 'Images', 'icon' => 'fa-image'],
        'video' => ['label' => 'Videos', 'icon' => 'fa-video'],
        'document' => ['label' => 'Documents', 'icon' => 'fa-file-pdf'],
        'other' => ['label' => 'Other', 'icon' => 'fa-file'],
    ];
    $req = request();
    $activeFilterCount = count(array_filter([
        'search' => $req->input('search'),
        'category' => $req->input('category'),
    ], fn ($v) => filled($v)));
@endphp

<div class="bg-[var(--color-paper)] rounded-lg border hairline p-4 mb-6">
    <form method="GET" class="space-y-3">
        <div class="flex flex-wrap items-center gap-3">
            <div class="relative flex-1 min-w-[260px]">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-[var(--color-steel)] text-sm"></i>
                <input type="search" name="search" value="{{ request()->input('search', '') }}" placeholder="Search media by file name or type…" class="w-full border hairline rounded-lg pl-9 pr-4 py-2.5 text-sm focus:ring-2 focus:ring-[var(--color-red)]">
            </div>

            <select name="category" data-auto-submit aria-label="Category" class="border hairline rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-[var(--color-red)]">
                <option value="">All Categories</option>
                @foreach($categoryMeta as $value => $meta)
                    <option value="{{ $value }}" @selected(($req->input('category') ?? null) === $value)>{{ $meta['label'] }}</option>
                @endforeach
            </select>

            <button type="submit" class="bg-[var(--color-ink)] text-white px-4 py-2.5 rounded-lg text-sm font-medium hover:bg-[var(--color-ink-soft)] transition">Filter</button>

            @if($activeFilterCount > 0)
                <a href="{{ route('admin.media.index') }}" class="text-sm text-[var(--color-steel)] hover:text-[var(--color-ink)]">Clear</a>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-3 pt-3 border-t hairline">
            <p class="text-sm text-[var(--color-steel)] ml-auto">
                {{ number_format($media->total() ?? 0) }} media item{{ ($media->total() ?? 0) === 1 ? '' : 's' }}
                @if($activeFilterCount > 0)
                    <span class="text-[var(--color-red)]">· {{ $activeFilterCount }} filter{{ $activeFilterCount === 1 ? '' : 's' }} applied</span>
                @endif
            </p>
        </div>
    </form>
</div>

<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-4">
    @forelse($media as $item)
        <div class="bg-[var(--color-paper)] rounded-lg border hairline overflow-hidden flex flex-col">
            <div class="relative aspect-[4/3] overflow-hidden bg-[var(--color-paper-dim)]">
                @php
                    $isImage = str_starts_with($item->mime_type, 'image/');
                    $preview = $isImage ? $item->url : null;
                @endphp
                @if($isImage)
                    <img src="{{ $preview }}" alt="{{ $item->original_name }}" class="w-full h-full object-cover">
                @else
                    <div class="w-full h-full flex items-center justify-center text-[var(--color-steel)]">
                        <i class="fa-solid @switch($item->category)
                            @case('video') fa-video
                            @case('document') fa-file-pdf
                            @default fa-file
                        @endswitch text-4xl"></i>
                    </div>
                @endif
                @if(! $item->is_active)
                    <span class="absolute top-2 right-2 px-2 py-1 rounded text-[10px] font-medium bg-[var(--color-steel)]/90 text-white">Inactive</span>
                @endif
            </div>
            <div class="p-3">
                <p class="text-sm font-medium text-[var(--color-ink)] truncate" title="{{ $item->original_name }}">{{ $item->original_name }}</p>
                <p class="text-[11px] text-[var(--color-steel)] font-mono truncate">{{ $item->path }}</p>
                <div class="flex items-center justify-between mt-2">
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-medium bg-[var(--color-paper-dim)] text-[var(--color-ink-soft)]">
                        <i class="fa-solid {{ $categoryMeta[$item->category]['icon'] ?? 'fa-file' }} text-[9px]"></i>
                        {{ ucfirst((string) $item->category) }}
                    </span>
                    <a href="{{ $item->url }}" target="_blank" rel="noopener" class="text-xs text-[var(--color-red)] hover:text-[var(--color-red-dark)] font-medium">Open</a>
                </div>
            </div>
            <div class="p-2 border-t hairline flex items-center justify-between bg-[var(--color-paper-dim)]">
                <a href="{{ route('admin.media.download', $item->getKey()) }}" class="text-[var(--color-steel)] hover:text-[var(--color-ink)] text-[11px] flex items-center gap-1" title="Download {{ $item->original_name }}">
                    <i class="fa-solid fa-download text-[10px]"></i>
                    Download
                </a>
                <div class="flex items-center gap-1">
                    <form method="POST" action="{{ route('admin.media.toggleStatus', $item->getKey()) }}" class="inline" data-confirm="Toggle visibility of &quot;{{ $item->original_name }}&quot;?">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="w-6 h-6 rounded hover:bg-[var(--color-line)] flex items-center justify-center text-[var(--color-steel)] hover:text-[var(--color-ink)]" title="{{ $item->is_active ? 'Hide' : 'Show' }}">
                            <i class="fa-solid {{ $item->is_active ? 'fa-eye-slash' : 'fa-eye' }} text-[10px]"></i>
                        </button>
                    </form>
                    <a href="{{ route('admin.media.edit', $item->getKey()) }}" class="w-6 h-6 rounded hover:bg-[var(--color-line)] flex items-center justify-center text-[var(--color-steel)] hover:text-[var(--color-ink)]" title="Edit">
                        <i class="fa-solid fa-pen text-[10px]"></i>
                    </a>
                    <form method="POST" action="{{ route('admin.media.destroy', $item->getKey()) }}" class="inline" data-confirm="Delete &quot;{{ $item->original_name }}&quot;? This cannot be undone.">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-6 h-6 rounded hover:bg-[var(--color-red)]/10 flex items-center justify-center text-[var(--color-red)] hover:text-[var(--color-red-dark)]" title="Delete">
                            <i class="fa-solid fa-trash text-[10px]"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @empty
        <div class="col-span-full px-6 py-12 text-center">
            <div class="w-12 h-12 mx-auto rounded-full bg-[var(--color-paper-dim)] flex items-center justify-center mb-3">
                <i class="fa-solid fa-images text-[var(--color-steel)]"></i>
            </div>
            <p class="text-sm font-medium text-[var(--color-ink)]">No media found</p>
            <p class="text-sm text-[var(--color-steel)] mt-1">
                @if($activeFilterCount > 0)
                    <a href="{{ route('admin.media.index') }}" class="text-[var(--color-red)] hover:text-[var(--color-red-dark)] font-medium">Clear the filters</a> to see every item.
                @else
                    <a href="{{ route('admin.media.create') }}" class="text-[var(--color-red)] hover:text-[var(--color-red-dark)] font-medium">Upload your first file</a> to get started.
                @endif
            </p>
        </div>
    @endforelse
</div>

@if(method_exists($media, 'links'))
    <div class="p-4 border-t hairline">{{ $media->links() }}</div>
@endif
@endsection
