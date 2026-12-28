@extends('layouts.admin')
@section('title', 'Theme Colors')
@section('header')
<div class="flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Theme Colors</h1>
        <p class="text-sm text-[var(--color-steel)] mt-1">Customize the major colors used across the storefront.</p>
    </div>
</div>
@endsection
@section('content')
@php
    $colorFields = [
        ['name' => 'color_ink', 'label' => 'Ink', 'hint' => 'Primary text', 'var' => '--color-ink'],
        ['name' => 'color_ink_soft', 'label' => 'Ink Soft', 'hint' => 'Secondary text', 'var' => '--color-ink-soft'],
        ['name' => 'color_paper', 'label' => 'Paper', 'hint' => 'Page background', 'var' => '--color-paper'],
        ['name' => 'color_paper_dim', 'label' => 'Paper Dim', 'hint' => 'Subtle surfaces', 'var' => '--color-paper-dim'],
        ['name' => 'color_line', 'label' => 'Line', 'hint' => 'Borders & dividers', 'var' => '--color-line'],
        ['name' => 'color_steel', 'label' => 'Steel', 'hint' => 'Muted text', 'var' => '--color-steel'],
        ['name' => 'color_red', 'label' => 'Red', 'hint' => 'Brand accent', 'var' => '--color-red'],
        ['name' => 'color_red_dark', 'label' => 'Red Dark', 'hint' => 'Accent hover', 'var' => '--color-red-dark'],
        ['name' => 'color_sale', 'label' => 'Sale', 'hint' => 'Sale & success', 'var' => '--color-sale'],
    ];
@endphp
<div class="flex gap-6">
    @include('admin.setting._nav')

    <form method="POST" action="{{ route('admin.settings.theme.update') }}" class="flex-1 min-w-0 space-y-6">
        @csrf @method('PUT')

        <div class="bg-[var(--color-paper)] rounded-lg border hairline p-6" id="theme">
            <h2 class="font-semibold text-[var(--color-ink)] mb-1 flex items-center"><i class="fa-solid fa-palette mr-2 text-[var(--color-red)]"></i> Theme Colors</h2>
            <p class="text-xs text-[var(--color-steel)] mb-4">Customize the major colors used across the storefront.</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($colorFields as $field)
                    @php($value = old($field['name'], $settings[$field['name']] ?? '#000000'))
                    <div>
                        <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">{{ $field['label'] }} <span class="font-normal text-xs text-[var(--color-steel)]">{{ $field['hint'] }}</span> <span class="text-xs text-[var(--color-steel)]">{{ $field['var'] }}</span></label>
                        <div class="flex items-center gap-2">
                            <div class="relative flex-1">
                                <input type="color" name="{{ $field['name'] }}" value="{{ $value }}" class="absolute inset-0 w-full h-10 rounded-lg border hairline cursor-pointer opacity-0">
                                <div class="absolute inset-0 flex items-center px-2 pointer-events-none">
                                    <span class="color-hex text-xs font-mono text-[var(--color-ink)] bg-[var(--color-paper)]/50 px-1 rounded leading-none">{{ $value }}</span>
                                </div>
                            </div>
                            <div class="w-10 h-10 rounded-lg border hairline overflow-hidden flex-shrink-0">
                                <div class="w-full h-full" style="background-color: {{ $value }}"></div>
                            </div>
                        </div>
                        @error($field['name']) <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                    </div>
                @endforeach
            </div>
        </div>

        <div class="sticky bottom-0 bg-[var(--color-paper)] border-t hairline p-4 flex justify-end">
            <button type="submit" class="bg-[var(--color-red)] text-white px-6 py-3 rounded-lg font-semibold hover:bg-[var(--color-red-dark)] flex items-center">
                <i class="fa-solid fa-save mr-2"></i> Save Settings
            </button>
        </div>
    </form>
</div>
@endsection
