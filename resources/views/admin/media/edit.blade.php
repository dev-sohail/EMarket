@extends('layouts.admin')

@section('title', 'Edit Media')

@section('header')
<div class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="font-display text-2xl font-bold text-[var(--color-ink)]">Edit Media</h1>
        <p class="text-sm text-[var(--color-steel)] mt-1">
            <span class="font-mono">{{ $media->getKey() }}</span> · uploaded {{ $media->created_at?->diffForHumans() }}
        </p>
    </div>
    <a href="{{ route('admin.media.index') }}" class="text-sm text-[var(--color-steel)] hover:text-[var(--color-ink)]">Back to Media Center</a>
</div>
@endsection

@section('content')
<form method="POST" action="{{ route('admin.media.update', $media->getKey()) }}" enctype="multipart/form-data">
    @csrf
    @method('PUT')

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-[var(--color-paper)] rounded-lg border hairline p-5">
            <div class="mb-4">
                <label class="block text-sm font-medium text-[var(--color-ink)] mb-1">Replace file</label>
                <input type="file" name="file" class="block w-full text-sm text-[var(--color-steel)] file:mr-3 file:py-1 file:px-3 file:rounded file:border-0 file:text-sm file:font-medium bg-[var(--color-red)] text-white hover:bg-[var(--color-red-dark)]">
                <p class="text-[11px] text-[var(--color-steel)] mt-1">Leave unchanged to keep the existing file. Images up to 4 MB, videos and documents up to 20 MB.</p>
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-[var(--color-ink)] mb-1">Category</label>
                <select name="category" class="w-full border hairline rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-[var(--color-red)]">
                    @foreach(['image' => 'Image', 'video' => 'Video', 'document' => 'Document', 'other' => 'Other'] as $value => $label)
                        <option value="{{ $value }}" @selected($media->category === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-[var(--color-ink)] mb-1">Alt text</label>
                <input type="text" name="alt_text" value="{{ old('alt_text', $media->alt_text) }}" placeholder="Describe the file for accessibility" class="w-full border hairline rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-[var(--color-red)]">
                <p class="text-[11px] text-[var(--color-steel)] mt-1">Optional description used as the image alt attribute on the storefront.</p>
            </div>
        </div>

        <div class="bg-[var(--color-paper)] rounded-lg border hairline p-5 flex flex-col justify-between">
            <div class="space-y-3">
                <div>
                    <p class="text-[11px] text-[var(--color-steel)] font-semibold uppercase tracking-wider mb-1">Current file</p>
                    @if(str_starts_with($media->mime_type, 'image/'))
                        <img src="{{ $media->url }}" alt="{{ $media->original_name }}" class="max-w-full max-h-48 rounded border hairline">
                    @else
                        <div class="flex items-center gap-2 p-3 rounded border hairline bg-[var(--color-paper-dim)]">
                            <i class="fa-solid fa-file text-[var(--color-steel)]"></i>
                            <span class="text-sm text-[var(--color-ink)]">{{ $media->original_name }}</span>
                        </div>
                    @endif
                    <p class="text-[11px] text-[var(--color-steel)] font-mono mt-2 break-all">{{ $media->path }}</p>
                </div>
                <div>
                    <p class="text-[11px] text-[var(--color-steel)] font-semibold uppercase tracking-wider mb-1">Public URL</p>
                    <div class="p-2 rounded bg-[var(--color-paper-dim)] border hairline">
                        <input type="text" value="{{ $media->url }}" readonly class="w-full text-xs font-mono text-[var(--color-ink)] bg-transparent border-0" data-copy-url>
                    </div>
                </div>
                <div>
                    <p class="text-[11px] text-[var(--color-steel)] font-semibold uppercase tracking-wider mb-1">Mime type · Size</p>
                    <p class="text-sm text-[var(--color-ink)]">{{ $media->mime_type }} · {{ number_format($media->file_size / 1024, 1) }} KB</p>
                </div>
            </div>
            <button type="submit" class="bg-[var(--color-red)] text-white px-6 py-2.5 rounded-lg text-sm font-medium hover:bg-[var(--color-red-dark)] transition">Update Media</button>
        </div>
    </div>
</form>
@endsection
