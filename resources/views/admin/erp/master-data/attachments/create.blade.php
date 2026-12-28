@extends('layouts.admin')

@section('title', 'Upload Attachment')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Upload Attachment</h1>
        <p class="text-[var(--color-steel)] mt-1">Attach a file to a record</p>
    </div>
    <a href="{{ route('admin.erp.master-data.attachments.index') }}"
       class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Back to List
    </a>
</div>

<form method="POST" action="{{ route('admin.erp.master-data.attachments.store') }}" class="space-y-6">
    @csrf

    {{-- Attachment Details --}}
    <div class="bg-white rounded-xl border border-[var(--color-line)] p-6">
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Attachment Details</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="lg:col-span-3">
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">File <span class="text-[var(--color-red)]">*</span></label>
                <input type="file" name="file" required class="block w-full text-sm text-[var(--color-steel)] file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-[var(--color-red)] file:text-white hover:file:bg-[var(--color-red)]/90 cursor-pointer">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Company</label>
                <select name="company_id" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    @foreach($companies as $company)
                        <option value="{{ $company->_id }}">{{ $company->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mt-4">
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Attachable Type</label>
                <input type="text" name="attachable_type" value="{{ old('attachable_type') }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent" placeholder="e.g. App\Models\Invoice">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Attachable ID</label>
                <input type="text" name="attachable_id" value="{{ old('attachable_id') }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Category</label>
                <select name="category" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    <option value="">Uncategorized</option>
                    <option value="document">Document</option>
                    <option value="image">Image</option>
                    <option value="invoice">Invoice</option>
                    <option value="receipt">Receipt</option>
                    <option value="photo">Photo</option>
                    <option value="other">Other</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Notes</label>
                <input type="text" name="notes" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
        </div>
    </div>

    {{-- Actions --}}
    <div class="flex justify-end gap-3 pt-4 border-t border-[var(--color-line)]">
        <a href="{{ route('admin.erp.master-data.attachments.index') }}" class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-6 py-2.5 rounded-lg font-medium transition-colors">
            Cancel
        </a>
        <button type="submit" class="bg-[var(--color-red)] hover:bg-[var(--color-red)]/90 text-white px-6 py-2.5 rounded-lg font-medium transition-colors flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            Upload
        </button>
    </div>
</form>

@endsection
