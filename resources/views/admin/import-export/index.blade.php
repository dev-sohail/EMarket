@extends('layouts.admin')
@section('title', 'Import & Export')

@section('header')
<div class="flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Import & Export</h1>
        <p class="text-sm text-[var(--color-steel)] mt-1">Bulk import or export your data via CSV.</p>
    </div>
</div>
@endsection

@section('content')
<div class="space-y-6">

    {{-- Model selector --}}
    <div class="bg-[var(--color-paper)] rounded-lg border p-4">
        <form method="GET" action="{{ route('admin.import-export.index') }}" class="flex flex-col sm:flex-row items-start sm:items-center gap-4">
            <label for="model" class="text-sm font-medium text-[var(--color-ink-soft)] self-center sm:self-center">Data model</label>
            <select name="model" id="model" class="border rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent w-full sm:w-auto">
                @foreach($models as $key)
                    <option value="{{ $key }}" {{ $model === $key ? 'selected' : '' }}>{{ $labels[$key] ?? $key }}</option>
                @endforeach
            </select>
            <button type="submit" class="bg-[var(--color-red)] text-white px-4 py-2.5 rounded-lg text-sm font-medium hover:bg-[var(--color-red-dark)] transition whitespace-nowrap">Go</button>
            <input type="hidden" name="model" value="{{ $model }}">
        </form>
        <p class="text-xs text-[var(--color-steel)] mt-3">Select the data model to import from or export to.</p>
    </div>

    {{-- Export --}}
    <div class="bg-[var(--color-paper)] rounded-lg border p-6">
        <div class="flex items-center justify-between mb-3">
            <div>
                <h2 class="font-semibold text-[var(--color-ink)]">Export {{ $schema['label'] }}</h2>
                <p class="text-xs text-[var(--color-steel)]">Download all {{ strtolower($schema['label']) }} as a CSV file.</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('admin.import-export.export', $model) }}" class="inline-flex items-center gap-2 bg-[var(--color-red)] text-white px-4 py-2.5 rounded-lg text-sm font-medium hover:bg-[var(--color-red-dark)] transition">
                    <i class="fa-solid fa-download"></i> Export to CSV
                </a>
                <a href="{{ route('admin.import-export.sample', $model) }}" class="inline-flex items-center gap-2 border border-[var(--color-line)] text-[var(--color-ink-soft)] px-4 py-2.5 rounded-lg text-sm font-medium hover:bg-[var(--color-paper-dim)] transition">
                    <i class="fa-solid fa-file-csv"></i> Sample
                </a>
            </div>
        </div>
    </div>

    {{-- Import --}}
    <div class="bg-[var(--color-paper)] rounded-lg border p-6">
        <div class="flex items-center justify-between mb-3">
            <div>
                <h2 class="font-semibold text-[var(--color-ink)]">Import {{ $schema['label'] }}</h2>
                <p class="text-xs text-[var(--color-steel)]">Upload a CSV file to create or update {{ strtolower($schema['label']) }}. Existing records are matched and updated.</p>
            </div>
        </div>

        <div class="mb-4">
            <a href="{{ route('admin.import-export.sample', $model) }}" class="text-sm text-[var(--color-red)] hover:text-[var(--color-red-dark)] font-medium">
                <i class="fa-solid fa-file-csv mr-1"></i> Download Sample CSV
            </a>
        </div>

        @if(session('import_errors'))
            <div class="mb-4 bg-[var(--color-paper-dim)] border border-[var(--color-line)] rounded-lg p-4">
                <p class="text-sm font-medium text-[var(--color-red-dark)] mb-2">Errors:</p>
                <ul class="text-xs text-[var(--color-red)] list-disc list-inside space-y-1 max-h-40 overflow-y-auto">
                    @foreach(session('import_errors') as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.import-export.import', $model) }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div class="border-2 border-dashed border-[var(--color-line)] rounded-lg p-6 text-center hover:border-[var(--color-red)] transition">
                <i class="fa-solid fa-cloud-arrow-up text-3xl text-[var(--color-steel)] mb-2"></i>
                <p class="text-sm text-[var(--color-steel)] mb-2">Click to upload or drag & drop</p>
                <p class="text-xs text-[var(--color-steel)] mb-3">CSV file, max 10MB</p>
                <input type="file" name="csv_file" accept=".csv,txt" required class="block w-full text-sm text-[var(--color-steel)] file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-[var(--color-red)]/10 file:text-[var(--color-red)] hover:file:bg-[var(--color-red)]/20 cursor-pointer">
                @error('csv_file') <p class="mt-2 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
            </div>

            <div class="bg-[var(--color-paper-dim)] rounded-lg p-4 text-xs text-[var(--color-steel)]">
                <p class="font-medium mb-1">CSV Columns ({{ $schema['label'] }}):</p>
                <div class="mt-1 flex flex-wrap gap-1">
                    @foreach($schema['columns'] as $column)
                        <span class="bg-[var(--color-line)] px-2 py-0.5 rounded text-[var(--color-ink-soft)] font-mono">{{ $column }}</span>
                    @endforeach
                </div>
                @if(count($schema['relations']) > 0)
                    <p class="mt-1 text-xs text-[var(--color-steel)]">Relationships are pipe-separated names (e.g. <code class="bg-[var(--color-line)] px-1 rounded">Electronics|Gadgets</code>).</p>
                @endif
                <p class="mt-1 text-xs text-[var(--color-steel)]">Existing records are matched by: <code class="bg-[var(--color-line)] px-1 rounded">{{ implode(' or ', $schema['match']) }}</code>.</p>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="bg-[var(--color-red)] text-white px-6 py-2.5 rounded-lg text-sm font-medium hover:bg-[var(--color-red-dark)] transition">
                    <i class="fa-solid fa-upload mr-1"></i> Import CSV
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
