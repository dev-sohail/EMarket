@props([
    'name',
    'value' => null,
    'target' => null,
    'accept' => 'image',
    'label' => 'Media Library',
    'multiple' => false,
])

{{--
    Reusable Media Center picker.

    Renders a hidden input ($name) that receives the chosen media path plus a
    button that opens the shared picker modal (driven by setupMediaPickers() in
    resources/js/app.js). When $target names a preview element id, the picker
    also swaps that element's image once a media item is chosen.

    In $multiple mode the picker appends one hidden input per selection (under
    the same $name, which should then be an array such as "media_images[]") and
    shows a removable thumbnail chip for each, so a form can accept several
    library images at once.
--}}
<div class="{{ $multiple ? 'inline-flex flex-col gap-2' : 'inline-flex' }}"
     data-media-picker
     data-media-picker-multiple="{{ $multiple ? '1' : '0' }}"
     data-media-picker-url="{{ route('admin.media.picker') }}"
     data-media-picker-name="{{ $name }}"
     data-media-picker-target="{{ $target }}"
     data-media-picker-accept="{{ $accept }}">
    @unless($multiple)
        <input type="hidden" name="{{ $name }}" value="{{ old($name, $value) }}">
    @endunless
    <button type="button" class="media-picker-open inline-flex items-center gap-2 px-3 py-2 rounded-lg border hairline text-sm font-medium text-[var(--color-ink)] hover:bg-[var(--color-paper-dim)] transition">
        <i class="fa-solid fa-photo-film text-[var(--color-steel)]"></i>
        {{ $label }}
    </button>
    @if($multiple)
        <div class="media-picker-list flex flex-wrap gap-2"></div>
    @endif
</div>
