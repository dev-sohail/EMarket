@php
    $banner = $banner ?? null;
    $isEdit = $banner !== null;
    $imageValue = old('image', $banner?->image);
    $existingImages = $isEdit ? (array) $banner->images : [];
    $existingTimedelay = $isEdit ? $banner->timedelay : 5000;
@endphp

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-[var(--color-paper)] rounded-lg border hairline p-6">
            <div class="flex items-baseline justify-between mb-4">
                <h2 class="font-display font-semibold text-[var(--color-ink)]">Banner Information</h2>
                <p class="text-xs text-[var(--color-steel)]">Fields shown depend on the selected position.</p>
            </div>

            <div class="space-y-5">
                <div>
                    <label for="position-select" class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Position <span class="text-[var(--color-red)]">*</span></label>
                    <select name="position" id="position-select" required class="w-full border hairline rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[var(--color-red)] @error('position') border-[var(--color-red)] @enderror">
                        @if(! $isEdit)
                            <option value="">Select position</option>
                        @endif
                        @foreach([
                            'homepage' => 'Homepage (Hero)',
                            'promotional' => 'Promotional (Mid-page)',
                            'sale' => 'Sale (Coloured Banner)',
                            'footer' => 'Footer (Image + Text)',
                        ] as $value => $label)
                            <option value="{{ $value }}" @selected(old('position', $isEdit ? $banner->position : null) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('position') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>

                <div id="field-subtitle" class="hidden">
                    <label for="subtitle-input" class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Subtitle / Eyebrow</label>
                    <input type="text" id="subtitle-input" name="subtitle" value="{{ old('subtitle', $banner?->subtitle) }}" placeholder="New season, straight to your door" class="w-full border hairline rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[var(--color-red)]">
                </div>

                <div id="field-title">
                    <label for="title-input" class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Title <span class="title-required text-[var(--color-red)]">*</span></label>
                    <input type="text" id="title-input" name="title" value="{{ old('title', $banner?->title) }}" placeholder="Summer Sale" class="w-full border hairline rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[var(--color-red)] @error('title') border-[var(--color-red)] @enderror">
                    @error('title') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>

                <div id="field-description">
                    <label for="description-input" class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Description</label>
                    <textarea id="description-input" name="description" rows="3" placeholder="Short supporting copy shown under the title." class="w-full border hairline rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[var(--color-red)]">{{ old('description', $banner?->description) }}</textarea>
                    @error('description') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>

                {{-- Multi-image upload (homepage / promotional) --}}
                <div id="field-images">
                    <div class="flex items-baseline justify-between mb-3">
                        <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Banner Images <span class="image-required text-[var(--color-red)]">*</span></label>
                        <span class="text-xs text-[var(--color-steel)] font-normal">Up to 5 images for hero carousel</span>
                    </div>
                    <div id="images-list" class="space-y-3">
                        @foreach($existingImages as $idx => $imgPath)
                            <div id="image-item-{{ $idx }}" class="group relative bg-[var(--color-paper)] border hairline rounded-lg p-3">
                                <div class="flex items-start gap-3">
                                    <button type="button" data-action="remove-image" data-index="{{ $idx }}" class="text-[var(--color-red)] hover:text-[var(--color-red-dark)] transition-colors mt-1" title="Remove image">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>

                                    <div class="w-20 h-14 flex-shrink-0 rounded border hairline overflow-hidden bg-[var(--color-paper-dim)] relative">
                                        <img src="{{ asset('storage/' . $imgPath) }}" alt="Banner image {{ $idx + 1 }}" class="w-full h-full object-cover">
                                    </div>

                                    <div class="flex-1 min-w-0 space-y-2">
                                        <div class="flex items-center gap-2">
                                            <label class="text-[10px] uppercase tracking-wider text-[var(--color-steel)] font-medium">Image {{ $idx + 1 }}</label>
                                            <span class="px-2 py-0.5 text-[10px] bg-[var(--color-red)]/10 text-[var(--color-red)] rounded">Existing</span>
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <div class="w-28">
                                                <label class="block text-[10px] uppercase tracking-wider text-[var(--color-steel)] mb-1">Duration (ms)</label>
                                                <input type="number" name="image_timedelay[{{ $idx }}]" value="{{ old('image_timedelay.' . $idx, $existingTimedelay) }}" min="1000" max="300000" step="1000" class="w-full border hairline rounded px-2 py-1.5 text-xs text-[var(--color-ink)] focus:ring-1 focus:ring-[var(--color-red)]" placeholder="5000">
                                            </div>
                                            <button type="button" data-action="replace-image" data-index="{{ $idx }}" class="text-xs bg-white border hairline rounded px-3 py-1.5 text-[var(--color-ink-soft)] hover:bg-[var(--color-line)] transition whitespace-nowrap">
                                                <svg class="w-3.5 h-3.5 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                                                Replace
                                            </button>
                                            <input type="file" name="replace_images[{{ $idx }}]" accept="image/jpeg,image/png,image/jpg,image/gif,image/webp" class="hidden" data-action="preview-replace-image" data-index="{{ $idx }}">
                                        </div>
                                    </div>
                                </div>
                                <input type="hidden" name="existing_images[{{ $idx }}]" value="{{ $imgPath }}">
                            </div>
                        @endforeach
                        @for($i = count($existingImages); $i < min(5, count($existingImages) + 1); $i++)
                            <div id="image-item-new-{{ $i }}" class="group relative bg-[var(--color-paper)] border hairline border-dashed rounded-lg p-3 hover:border-[var(--color-line)] transition-colors">
                                <div class="flex items-start gap-3">
                                    <div class="w-20 h-14 flex-shrink-0 rounded border hairline relative overflow-hidden bg-[var(--color-paper-dim)]">
                                        <label class="absolute inset-0 w-full h-full cursor-pointer flex flex-col items-center justify-center gap-2 bg-[var(--color-paper-dim)]/50 hover:bg-[var(--color-paper-dim)]/80 transition-colors" for="new-image-{{ $i }}">
                                            <svg class="w-8 h-8 text-[var(--color-steel)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                                            <span class="text-[10px] text-[var(--color-steel)] font-medium">Click to upload</span>
                                        </label>
                                        <input type="file" id="new-image-{{ $i }}" name="images[]" accept="image/jpeg,image/png,image/jpg,image/gif,image/webp" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" data-action="preview-new-image" data-index="{{ $i }}">
                                        <div id="new-image-preview-{{ $i }}" class="absolute inset-0 w-full h-full flex items-center justify-center text-[var(--color-steel)] text-xs overflow-hidden hidden">
                                            <img src="" alt="Preview" class="w-full h-full object-cover">
                                        </div>
                                    </div>

                                    <div class="flex-1 min-w-0 space-y-2">
                                        <div class="flex items-center gap-2">
                                            <label class="text-[10px] uppercase tracking-wider text-[var(--color-steel)] font-medium">Image {{ $i + 1 }}</label>
                                            <span class="px-2 py-0.5 text-[10px] bg-[var(--color-ink-soft)]/10 text-[var(--color-ink-soft)] rounded">New</span>
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <div class="w-28">
                                                <label class="block text-[10px] uppercase tracking-wider text-[var(--color-steel)] mb-1">Duration (ms)</label>
                                                <input type="number" name="image_timedelay[]" value="{{ old('image_timedelay.' . $i, $existingTimedelay) }}" min="1000" max="300000" step="1000" class="w-full border hairline rounded px-2 py-1.5 text-xs text-[var(--color-ink)] focus:ring-1 focus:ring-[var(--color-red)]" placeholder="5000">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endfor
                    </div>
                    <button type="button" id="add-image-btn" class="w-full py-2.5 border border-[var(--color-line)] border-dashed rounded-lg text-sm text-[var(--color-ink-soft)] hover:bg-[var(--color-paper-dim)] hover:border-[var(--color-red)] hover:text-[var(--color-red)] transition flex items-center justify-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4v16m8-8H4"/></svg>
                        Add another image
                    </button>
                    <div class="mt-3">
                        <x-admin.media-picker name="images_path[]" :multiple="true" label="Choose from Media" />
                    </div>
                    @error('images') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                    @error('images_path') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                    <p class="mt-1 text-xs text-[var(--color-steel)]">Upload up to 5 images or pick from the Media Library. Set how long each image shows (milliseconds) in the hero carousel.</p>
                </div>

                {{-- Single image upload (footer / sale) --}}
                <div id="field-image" class="hidden">
                    <label for="image-input" class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Image <span class="image-required text-[var(--color-red)]">*</span></label>
                    @if($isEdit && $banner->image)
                        <div class="mb-3">
                            <img id="banner-image-preview" src="{{ asset('storage/' . $banner->image) }}" alt="{{ $banner->title }}" class="w-48 h-28 object-cover rounded border hairline">
                        </div>
                    @else
                        <div class="mb-3">
                            <img id="banner-image-preview" src="" alt="Preview" class="w-48 h-28 object-cover rounded border hairline hidden">
                        </div>
                    @endif
                    <div class="flex items-center gap-2">
                        <input type="file" id="image-input" name="image" accept="image/jpeg,image/png,image/jpg,image/gif,image/webp" class="flex-1 border hairline rounded-lg px-4 py-2.5 text-sm file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-[var(--color-paper-dim)] file:text-[var(--color-ink-soft)] hover:file:bg-[var(--color-line)]">
                        <x-admin.media-picker name="image_path" :value="$banner?->image" label="Media" target="banner-image-preview" />
                    </div>
                    @error('image') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                    @error('image_path') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                    <p class="mt-1 text-xs text-[var(--color-steel)]">JPEG, PNG, JPG, GIF or WebP. Max 4MB.{{ $isEdit ? ' Leave empty to keep the current image.' : '' }}</p>
                    <div id="image-preview" class="mt-3 hidden">
                        <img src="" alt="Preview" class="w-48 h-28 object-cover rounded border hairline">
                    </div>
                </div>

                <div id="field-color" class="hidden">
                    <label for="color-hex" class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Background Colour <span class="text-[var(--color-red)]">*</span> <span class="text-xs text-[var(--color-steel)]">(hex)</span></label>
                    <div class="flex items-center gap-3">
                        <input type="color" id="color-picker" value="{{ old('color', $banner?->color ?? '#DE9500') }}" class="w-12 h-10 rounded border hairline cursor-pointer flex-shrink-0">
                        <input type="text" name="color" id="color-hex" value="{{ old('color', $banner?->color ?? '#DE9500') }}" placeholder="#DE9500" maxlength="7" class="w-32 border hairline rounded-lg px-4 py-2.5 text-sm font-mono uppercase focus:ring-2 focus:ring-[var(--color-red)] @error('color') border-[var(--color-red)] @enderror">
                    </div>
                    @error('color') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                    <div id="color-preview" class="mt-3 h-12 rounded-lg border hairline" style="background-color: {{ old('color', $banner?->color ?? '#DE9500') }}"></div>
                </div>

                <div id="field-url">
                    <label for="url-input" class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Link URL</label>
                    <input type="url" id="url-input" name="url" value="{{ old('url', $banner->url ?? '') }}" placeholder="https://example.com" class="w-full border hairline rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[var(--color-red)] @error('url') border-[var(--color-red)] @enderror">
                    @error('url') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>

                <div id="field-cta">
                    <label for="cta-input" class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">CTA Button Text</label>
                    <input type="text" id="cta-input" name="cta_text" value="{{ old('cta_text', $banner?->cta_text) }}" placeholder="Shop Now" class="w-full border hairline rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[var(--color-red)]">
                </div>

                <div id="field-cta2" class="hidden">
                    <label for="cta2-input" class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Second CTA Button Text</label>
                    <input type="text" id="cta2-input" name="cta_text_2" value="{{ old('cta_text_2', $banner?->cta_text_2) }}" placeholder="View Collections" class="w-full border hairline rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[var(--color-red)]">
                </div>

                <div id="field-url2" class="hidden">
                    <label for="url2-input" class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Second Button Link URL</label>
                    <input type="url" id="url2-input" name="url_2" value="{{ old('url_2', $banner->url_2 ?? '') }}" placeholder="https://example.com" class="w-full border hairline rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[var(--color-red)] @error('url_2') border-[var(--color-red)] @enderror">
                    @error('url_2') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>
    </div>

    <div class="space-y-4 lg:sticky lg:top-0">
        <div class="bg-[var(--color-paper)] rounded-lg border hairline p-6">
            <h2 class="font-display font-semibold text-[var(--color-ink)] mb-4">Settings</h2>
            <div class="space-y-4">
                <div id="field-sort">
                    <label for="sort-input" class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Sort Order</label>
                    <input type="number" id="sort-input" name="sort_order" value="{{ old('sort_order', $banner?->sort_order ?? 0) }}" min="0" class="w-full border hairline rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[var(--color-red)]">
                </div>
                <div id="field-schedule">
                    <label for="starts-input" class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Starts At</label>
                    <input type="datetime-local" id="starts-input" name="starts_at" value="{{ old('starts_at', $banner?->starts_at?->format('Y-m-d\TH:i')) }}" class="w-full border hairline rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[var(--color-red)]">
                </div>
                <div id="field-schedule-end">
                    <label for="ends-input" class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Ends At</label>
                    <input type="datetime-local" id="ends-input" name="ends_at" value="{{ old('ends_at', $banner?->ends_at?->format('Y-m-d\TH:i')) }}" class="w-full border hairline rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[var(--color-red)]">
                </div>
                <div class="pt-3 border-t hairline">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $banner?->is_active ?? true)) class="rounded border-[var(--color-line)] text-[var(--color-red)] focus:ring-[var(--color-red)]">
                        <span class="text-sm text-[var(--color-ink-soft)]">Active</span>
                    </label>
                </div>
            </div>
        </div>

        <div id="position-hint" class="bg-[var(--color-paper-dim)] border hairline rounded-lg p-4 hidden">
            <h3 class="flex items-center gap-2 text-sm font-medium text-[var(--color-ink)] mb-1">
                <i class="fa-solid fa-circle-info text-[var(--color-red)]"></i>
                <span id="hint-title"></span>
            </h3>
            <p class="text-xs text-[var(--color-steel)]" id="hint-desc"></p>
        </div>

        <div class="bg-[var(--color-paper)] rounded-lg border hairline p-4">
            <p class="text-xs font-medium text-[var(--color-steel)] uppercase tracking-wider mb-3">Live Preview</p>
            <div id="live-preview" class="rounded-md overflow-hidden border hairline bg-[var(--color-paper-dim)]">
                <div id="live-preview-surface" class="px-4 py-5">
                    <p id="live-preview-subtitle" class="text-[10px] uppercase tracking-[0.14em] text-white/80 mb-1 hidden"></p>
                    <p id="live-preview-title" class="font-display text-base font-bold text-white leading-tight">Banner title</p>
                    <p id="live-preview-description" class="text-xs text-white/80 mt-1 hidden"></p>
                    <div id="live-preview-ctas" class="flex flex-wrap gap-2 mt-3"></div>
                </div>
            </div>
            <p class="text-[11px] text-[var(--color-steel)] mt-2">Approximate storefront rendering. Coloured sale banners use the chosen background; others fall back to the image or a neutral tone.</p>
        </div>

        <div class="flex flex-col gap-2">
            <button type="submit" class="w-full bg-[var(--color-red)] text-white py-3 rounded-lg text-sm font-semibold hover:bg-[var(--color-red-dark)] transition">{{ $submitLabel ?? ($isEdit ? 'Update Banner' : 'Create Banner') }}</button>
            <a href="{{ route('admin.banners.index') }}" class="w-full text-center py-2.5 rounded-lg border hairline text-sm text-[var(--color-ink-soft)] hover:bg-[var(--color-paper-dim)] transition">Cancel</a>
        </div>
    </div>
</div>