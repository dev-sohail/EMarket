@extends('layouts.admin')

@section('title', 'Upload Media')

@section('header')
<div class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="font-display text-2xl font-bold text-[var(--color-ink)]">Upload Media</h1>
        <p class="text-sm text-[var(--color-steel)] mt-1">Upload images, videos or documents to the media library.</p>
    </div>
    <a href="{{ route('admin.media.index') }}" class="text-sm text-[var(--color-steel)] hover:text-[var(--color-ink)]">Back to Media Center</a>
</div>
@endsection

@section('content')
<form method="POST" action="{{ route('admin.media.store') }}" enctype="multipart/form-data">
    @csrf

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-[var(--color-paper)] rounded-lg border hairline p-5">
            <div class="mb-4">
                <label class="block text-sm font-medium text-[var(--color-ink)] mb-1">File <span class="text-[var(--color-red)]">*</span></label>
                <input type="file" name="file" required class="block w-full text-sm text-[var(--color-steel)] file:mr-3 file:py-1 file:px-3 file:rounded file:border-0 file:text-sm file:font-medium bg-[var(--color-red)] text-white hover:bg-[var(--color-red-dark)]">
                <p class="text-[11px] text-[var(--color-steel)] mt-1">Images up to 4 MB, videos and documents up to 20 MB.</p>
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-[var(--color-ink)] mb-1">Category <span class="text-[var(--color-red)]">*</span></label>
                <select name="category" class="w-full border hairline rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-[var(--color-red)]">
                    <option value="image">Image</option>
                    <option value="video">Video</option>
                    <option value="document">Document</option>
                    <option value="other">Other</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-[var(--color-ink)] mb-1">Alt text</label>
                <input type="text" name="alt_text" placeholder="Describe the file for accessibility" class="w-full border hairline rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-[var(--color-red)]">
                <p class="text-[11px] text-[var(--color-steel)] mt-1">Optional description used as the image alt attribute on the storefront.</p>
            </div>
        </div>

        <div class="bg-[var(--color-paper)] rounded-lg border hairline p-5 flex flex-col justify-between">
            <div>
                <p class="text-sm text-[var(--color-steel)] mb-3">Preview how uploaded media is referenced on the storefront:</p>
                <div class="p-3 rounded bg-[var(--color-paper-dim)] border hairline text-xs text-[var(--color-steel)] font-mono break-all">
                    {{ asset('storage/media/example.jpg') }}
                </div>
                <p class="text-[11px] text-[var(--color-steel)] mt-3">Every media record exposes a <code class="font-mono">{{ url('/') }}</code>-based URL through its <code class="font-mono">url</code> accessor.</p>
            </div>
            <button type="submit" class="bg-[var(--color-red)] text-white px-6 py-2.5 rounded-lg text-sm font-medium hover:bg-[var(--color-red-dark)] transition">Upload File</button>
        </div>
    </div>
</form>
@endsection
