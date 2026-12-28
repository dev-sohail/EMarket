@extends('layouts.admin')

@section('title', 'Attachments')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Attachment Details</h1>
        <p class="text-[var(--color-steel)] mt-1">{{ $attachment->filename }}</p>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    <div>
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Attachment Information</h2>
        <dl class="space-y-2">
            <dt class="text-sm font-medium text-[var(--color-steel)]">Filename</dt>
            <dd class="font-medium text-[var(--color-ink)]">{{ $attachment->filename }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Category</dt>
            <dd class="text-[var(--color-steel)]">{{ ucfirst($attachment->category) }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">File Size</dt>
            <dd class="font-mono text-[var(--color-ink)]">{{ $attachment->file_size }} bytes</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Uploaded On</dt>
            <dd class="text-[var(--color-steel)]">{{ $attachment->created_at->format('d/m/Y H:i') }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Uploaded By</dt>
            <dd class="text-[var(--color-steel)]">{{ $attachment->uploadedBy->name ?? 'System' }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Mime Type</dt>
            <dd class="text-[var(--color-steel)]">{{ $attachment->mime_type ?? 'unknown' }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Company</dt>
            <dd class="text-[var(--color-steel)]">{{ $attachment->company->name ?? 'N/A' }}</dd>
        </dl>
    </div>

    <div>
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4 mt-6">Related Records</h2>
        <dl class="space-y-2">
            <dt class="text-sm font-medium text-[var(--color-steel)]">Attached To</dt>
            <dd class="text-[var(--color-steel)]">
                @if($attachment->attachable)
                    {{ $attachment->attachable_type ?? 'N/A' }} ({{ $attachment->attachable_id ?? 'N/A' }})
                @else
                    N/A
                @endif
            </dd>
        </dl>
    </div>
</div>

@endsection
