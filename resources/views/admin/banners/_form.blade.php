@php
    $banner = $banner ?? null;
    $isEdit = $banner !== null;
    $imageValue = old('image', $banner?->image);
    $isHero = $isEdit && $banner->position === 'homepage';
    $existingImages = $isHero ? (array) $banner->images : [];
    // A homepage banner saved before the carousel existed stores a single
    // `image`; surface it as a carousel slide so editing cannot silently drop it.
    if ($isHero && empty($existingImages) && $banner->image) {
        $existingImages = [$banner->image];
    }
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

                {{-- Multi-image carousel picker (homepage hero only) --}}
                <div id="field-images">
                    <div class="flex items-baseline justify-between mb-3">
                        <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Banner Images <span class="image-required text-[var(--color-red)]">*</span></label>
                        <span class="text-xs text-[var(--color-steel)] font-normal">Up to 5 images for the hero carousel</span>
                    </div>

                    {{-- Existing carousel images. Each can be removed or replaced.
                         The list element is always present (even when empty) so the
                         banner script can bind its delegated remove handler. --}}
                    <div id="images-list" class="space-y-3">
                        @foreach($existingImages as $idx => $imgPath)
                            <div id="image-item-{{ $idx }}" class="group relative bg-[var(--color-paper)] border hairline rounded-lg p-3">
                                <div class="flex items-center gap-3">
                                    <button type="button" data-action="remove-image" data-index="{{ $idx }}" class="text-[var(--color-red)] hover:text-[var(--color-red-dark)] transition-colors" title="Remove image">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>

                                    <div class="w-20 h-14 flex-shrink-0 rounded border hairline overflow-hidden bg-[var(--color-paper-dim)] relative">
                                        <img src="{{ media_url($imgPath) }}" alt="Banner image {{ $idx + 1 }}" id="existing-image-preview-{{ $idx }}" class="w-full h-full object-cover">
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <span class="text-[10px] uppercase tracking-wider text-[var(--color-steel)] font-medium">Image {{ $idx + 1 }}</span>
                                        <span class="px-2 py-0.5 text-[10px] bg-[var(--color-red)]/10 text-[var(--color-red)] rounded">Existing</span>
                                    </div>

                                    <div class="ml-auto">
                                        <x-admin.media-picker name="replace_images_path[{{ $idx }}]" :value="$imgPath" target="existing-image-preview-{{ $idx }}" label="Replace" />
                                    </div>
                                </div>
                                <input type="hidden" name="existing_images[{{ $idx }}]" value="{{ $imgPath }}">
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-3 p-3 border border-dashed border-[var(--color-line)] rounded-lg">
                        <x-admin.media-picker name="images_path[]" :multiple="true" label="Choose from Media" />
                        <p class="mt-2 text-xs text-[var(--color-steel)]">{{ $existingImages ? 'Add more images to the carousel, or remove the existing ones above.' : 'Pick the images for the carousel.' }}</p>
                    </div>

                    <div class="mt-4 w-44">
                        <label for="timedelay-input" class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Slide Duration (ms)</label>
                        <input type="number" id="timedelay-input" name="timedelay" value="{{ old('timedelay', $existingTimedelay) }}" min="1000" max="300000" step="1000" placeholder="5000" class="w-full border hairline rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[var(--color-red)] @error('timedelay') border-[var(--color-red)] @enderror">
                        <p class="mt-1 text-xs text-[var(--color-steel)]">How long each image shows, in milliseconds (1000&ndash;300000).</p>
                        @error('timedelay') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                    </div>

                    @error('images') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                    @error('images_path') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>

                {{-- Single image upload (footer / sale) --}}
                <div id="field-image" class="hidden">
                    <label for="image-input" class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Image <span class="image-required text-[var(--color-red)]">*</span></label>
                    @if($isEdit && $banner->image)
                    <div class="mb-3">
                        <img id="banner-image-preview" src="{{ media_url($banner->image) }}" alt="{{ $banner->title }}" class="w-48 h-28 object-cover rounded border hairline">
                    </div>
                    @else
                    <div class="mb-3">
                        <img id="banner-image-preview" src="" alt="Preview" class="w-48 h-28 object-cover rounded border hairline hidden">
                    </div>
                    @endif
                    <x-admin.media-picker name="image_path" :value="$banner?->image" label="Choose Media" target="banner-image-preview" />
                    @error('image') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                    @error('image_path') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                    <p class="mt-1 text-xs text-[var(--color-steel)]">Select from Media Center.{{ $isEdit ? ' Leave empty to keep the current image.' : '' }}</p>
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

                {{-- Shared media contract. Every position can use a single image,
                     an image carousel, a standalone video, or background media. --}}
                <div id="field-media-type">
                    <label for="media-type" class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Media Type</label>
                    <select name="media_type" id="media-type" class="w-full border hairline rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[var(--color-red)]">
                        @foreach(['image' => 'Image / carousel', 'video' => 'Video'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('media_type', $banner?->media_type ?? 'image') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div id="field-video" class="hidden">
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Banner Video</label>
                    <x-admin.media-picker name="video_path" :value="old('video_path', $banner?->video_path)" accept="video" label="Choose Video" />
                    @error('video_path') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>

                <div id="field-poster" class="hidden">
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Video Poster</label>
                    <x-admin.media-picker name="poster_path" :value="old('poster_path', $banner?->poster_path)" label="Choose Poster" />
                    <p class="mt-1 text-xs text-[var(--color-steel)]">Shown until the video starts and when autoplay is unavailable.</p>
                </div>

                <div id="field-mobile-image" class="hidden">
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Mobile Image</label>
                    <x-admin.media-picker name="mobile_image" :value="old('mobile_image', $banner?->mobile_image)" label="Choose Mobile Image" />
                    <p class="mt-1 text-xs text-[var(--color-steel)]">Optional replacement for small screens.</p>
                </div>

                <div id="field-background-type">
                    <label for="background-type" class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Background</label>
                    <select name="background_type" id="background-type" class="w-full border hairline rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[var(--color-red)]">
                        @foreach(['none' => 'None', 'image' => 'Background image', 'video' => 'Background video'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('background_type', $banner?->background_type ?? 'none') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div id="field-background-image" class="hidden">
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Background Image</label>
                    <x-admin.media-picker name="background_image" :value="old('background_image', $banner?->background_image)" label="Choose Background" />
                </div>

                <div id="field-background-video" class="hidden">
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Background Video</label>
                    <x-admin.media-picker name="background_video" :value="old('background_video', $banner?->background_video)" accept="video" label="Choose Background Video" />
                </div>

                <div id="field-overlay" class="hidden">
                    <label for="overlay-opacity" class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Background Overlay</label>
                    <input type="number" id="overlay-opacity" name="overlay_opacity" min="0" max="100"
                           value="{{ old('overlay_opacity', $banner?->overlay_opacity ?? 35) }}"
                           class="w-full border hairline rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[var(--color-red)] @error('overlay_opacity') border-[var(--color-red)] @enderror">
                    <p class="mt-1 text-xs text-[var(--color-steel)]">Darkness over background media, from 0 to 100 percent.</p>
                    @error('overlay_opacity') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>

                <div id="field-layout" class="hidden">
                    <label for="layout" class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Layout</label>
                    <select name="layout" id="layout" class="w-full border hairline rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[var(--color-red)]">
                        @foreach(['split' => 'Split text and media', 'overlay' => 'Text over media', 'background' => 'Background media', 'color' => 'Solid colour'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('layout', $banner?->layout ?? 'split') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div id="field-playback" class="hidden border hairline rounded-lg p-3">
                    <p class="text-sm font-medium mb-2">Video playback</p>
                    <div class="flex flex-wrap gap-4 text-sm">
                        <label class="flex items-center gap-2">
                            <input type="checkbox" name="autoplay" value="1" @checked(old('autoplay', $banner?->autoplay ?? true))> Autoplay
                        </label>
                        <label class="flex items-center gap-2">
                            <input type="checkbox" name="muted" value="1" @checked(old('muted', $banner?->muted ?? true))> Muted
                        </label>
                        <label class="flex items-center gap-2">
                            <input type="checkbox" name="loop" value="1" @checked(old('loop', $banner?->loop ?? true))> Loop
                        </label>
                    </div>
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
                <div id="field-status">
                    <label for="status-select" class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Status</label>
                    <select id="status-select" name="status" class="w-full border hairline rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[var(--color-red)]">
                        <option value="publish" @selected(old('status', $banner?->status() ?? 'publish') === 'publish')>Publish (visible now)</option>
                        <option value="schedule" @selected(old('status', $banner?->status() ?? 'publish') === 'schedule')>Schedule (starts in the future)</option>
                        <option value="unpublish" @selected(old('status', $banner?->status() ?? 'publish') === 'unpublish')>Unpublish (hidden)</option>
                    </select>
                    <p class="text-[11px] text-[var(--color-steel)] mt-1">Publish = live now. Schedule = set the start and end dates below. Unpublish = hidden from storefront.</p>
                </div>
                <div id="field-schedule-start" class="hidden">
                    <label for="starts-input" class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Starts At</label>
                    <input type="datetime-local" id="starts-input" name="starts_at" value="{{ old('starts_at', $banner?->starts_at?->format('Y-m-d\TH:i')) }}" class="w-full border hairline rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[var(--color-red)]">
                </div>
                <div id="field-schedule-end" class="hidden">
                    <label for="ends-input" class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Ends At</label>
                    <input type="datetime-local" id="ends-input" name="ends_at" value="{{ old('ends_at', $banner?->ends_at?->format('Y-m-d\TH:i')) }}" class="w-full border hairline rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[var(--color-red)]">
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