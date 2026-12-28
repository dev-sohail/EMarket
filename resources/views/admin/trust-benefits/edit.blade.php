@extends('layouts.admin')

@section('title', 'Edit Trust Benefit')

@section('header')
<div class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Edit Trust Benefit</h1>
        <p class="text-sm text-[var(--color-steel)] mt-1">Update trust badge details.</p>
    </div>
    <a href="{{ route('admin.trust-benefits.index') }}" class="bg-[var(--color-paper-dim)] text-[var(--color-ink-soft)] px-4 py-2 rounded-lg text-sm font-medium hover:bg-[var(--color-line)] transition flex items-center gap-2">
        <i class="fa-solid fa-arrow-left mr-2"></i> Back
    </a>
</div>
@endsection

@section('content')
<form method="POST" action="{{ route('admin.trust-benefits.update', $trustBenefit) }}" class="bg-[var(--color-paper)] rounded-lg border p-6 max-w-4xl">
    @csrf
    @method('PUT')

    <div class="mb-6">
        <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Icon <span class="text-[var(--color-red)]">*</span></label>
        <div class="grid grid-cols-4 sm:grid-cols-6 lg:grid-cols-8 gap-3">
            @foreach ($icons as $class => $label)
                <label class="flex flex-col items-center gap-2 p-4 border rounded-lg cursor-pointer hover:bg-[var(--color-paper-dim)] transition {{ $trustBenefit->icon === $class ? 'border-[var(--color-red)] bg-[var(--color-red)]/5' : '' }}">
                    <input type="radio" name="icon" value="{{ $class }}" {{ $trustBenefit->icon === $class ? 'checked' : '' }} class="sr-only">
                    <i class="{{ $class }} text-3xl text-[var(--color-red)]"></i>
                    <span class="text-xs text-center text-[var(--color-ink-soft)]">{{ $label }}</span>
                </label>
            @endforeach
        </div>
        @error('icon') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
    </div>

    <div class="mb-6">
        <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Title <span class="text-[var(--color-red)]">*</span></label>
        <input type="text" name="title" value="{{ old('title', $trustBenefit->title) }}" maxlength="255" class="w-full border rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]" required>
        @error('title') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
    </div>

    <div class="mb-6">
        <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Description</label>
        <textarea name="description" rows="3" class="w-full border rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">{{ old('description', $trustBenefit->description) }}</textarea>
        @error('description') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
        <p class="mt-1 text-xs text-[var(--color-steel)]">Optional short description displayed under the title.</p>
    </div>

    <div class="mb-6">
        <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Sort Order</label>
        <input type="number" name="sort_order" value="{{ old('sort_order', $trustBenefit->sort_order) }}" min="0" class="w-full border rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
        @error('sort_order') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
        <p class="mt-1 text-xs text-[var(--color-steel)]">Lower numbers appear first.</p>
    </div>

    <div class="mb-6 flex items-center gap-3">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" id="is_active" {{ old('is_active', $trustBenefit->is_active) ? 'checked' : '' }} class="h-5 w-5 rounded border-[var(--color-line)] text-[var(--color-red)] focus:ring-[var(--color-red)]">
        <label for="is_active" class="text-sm font-medium text-[var(--color-ink-soft)] cursor-pointer">Active</label>
    </div>

<div class="flex justify-end gap-3">
    <a href="{{ route('admin.trust-benefits.index') }}" class="bg-[var(--color-paper-dim)] text-[var(--color-ink-soft)] px-6 py-3 rounded-lg font-semibold hover:bg-[var(--color-line)] transition">Cancel</a>
    <button type="submit" class="bg-[var(--color-red)] text-white px-6 py-3 rounded-lg font-semibold hover:bg-[var(--color-red-dark)] transition flex items-center">
        <i class="fa-solid fa-save mr-2"></i> Save
    </button>
</div>
</form>
@endsection