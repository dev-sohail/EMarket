@extends('layouts.admin')

@section('title', 'Blog Settings')

@section('header')
<div class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Blog Settings</h1>
        <p class="text-sm text-[var(--color-steel)] mt-1">Configure blog display and publishing settings.</p>
    </div>
    <a href="{{ route('admin.blogs.index') }}" class="bg-[var(--color-paper-dim)] text-[var(--color-ink-soft)] px-4 py-2 rounded-lg text-sm font-medium hover:bg-[var(--color-line)] transition flex items-center gap-2">
        <i class="fa-solid fa-arrow-left mr-2"></i> Back to Blogs
    </a>
</div>
@endsection

@section('content')
<form method="POST" action="{{ route('admin.blogs.settings.update') }}" class="bg-[var(--color-paper)] rounded-lg border p-6 max-w-xl">
    @csrf
    @method('PUT')

    <div class="mb-6">
        <label class="flex items-center gap-2 cursor-pointer">
            <input type="hidden" name="blogs_enabled" value="0">
            <input type="checkbox" name="blogs_enabled" value="1" @checked((bool) old('blogs_enabled', $settings['blogs_enabled'] ?? true)) class="rounded border-[var(--color-line)] text-[var(--color-red)] focus:ring-[var(--color-red)]">
            <span class="text-sm text-[var(--color-ink-soft)]">Enable Blog on Site</span>
        </label>
        <p class="mt-1 text-xs text-[var(--color-steel)]">When disabled, blog posts will not be visible on the storefront.</p>
    </div>

    <div class="flex justify-end">
        <button type="submit" class="bg-[var(--color-red)] text-white px-6 py-3 rounded-lg font-semibold hover:bg-[var(--color-red-dark)] flex items-center">
            <i class="fa-solid fa-save mr-2"></i> Save Settings
        </button>
    </div>
</form>
@endsection