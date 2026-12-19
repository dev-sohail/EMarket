@extends('layouts.admin')
@section('title', 'General Settings')
@section('header')
<div class="flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">General Settings</h1>
        <p class="text-sm text-[var(--color-steel)] mt-1">Store identity, logos and SEO metadata.</p>
    </div>
</div>
@endsection
@section('content')
<div class="flex gap-6">
    @include('admin.setting._nav')

    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="flex-1 min-w-0 space-y-6">
        @csrf @method('PUT')

        {{-- Store identity --}}
        <div class="bg-[var(--color-paper)] rounded-lg border hairline p-6" id="general">
            <h2 class="font-semibold text-[var(--color-ink)] mb-1 flex items-center"><i class="fa-solid fa-house mr-2 text-[var(--color-red)]"></i> Store Information</h2>
            <p class="text-xs text-[var(--color-steel)] mb-4">Basic information about your store.</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Store Name</label>
                    <input type="text" name="store_name" value="{{ old('store_name', $settings['store_name'] ?? '') }}" class="w-full border hairline rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
                    @error('store_name') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Store Tagline</label>
                    <input type="text" name="store_tagline" value="{{ old('store_tagline', $settings['store_tagline'] ?? '') }}" class="w-full border hairline rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
                    @error('store_tagline') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Store Description</label>
                    <textarea name="store_description" rows="3" class="w-full border hairline rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">{{ old('store_description', $settings['store_description'] ?? '') }}</textarea>
                    @error('store_description') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Top Bar Message</label>
                    <input type="text" name="store_top_bar_message" value="{{ old('store_top_bar_message', $settings['store_top_bar_message'] ?? '') }}" placeholder="Free shipping on orders over {{ currency_symbol() }} 99" class="w-full border hairline rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
                    @error('store_top_bar_message') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                    <p class="mt-1 text-xs text-[var(--color-steel)]">Displayed in the store top bar. Leave empty to hide.</p>
                </div>
            </div>
        </div>

        {{-- Logos --}}
        <div class="bg-[var(--color-paper)] rounded-lg border hairline p-6" id="logos">
            <h2 class="font-semibold text-[var(--color-ink)] mb-1 flex items-center"><i class="fa-solid fa-image mr-2 text-[var(--color-red)]"></i> Logos &amp; Favicon</h2>
            <p class="text-xs text-[var(--color-steel)] mb-4">Uploads are cropped to a square. Pick from the Media Center or upload a new file.</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Store Logo</label>
                    @if($settings['store_logo'] ?? '')
                        <img src="{{ asset('storage/' . $settings['store_logo']) }}" class="w-20 h-20 object-cover rounded-full mb-2 border hairline" id="logo-preview">
                    @else
                        <div id="logo-preview" class="w-20 h-20 rounded-full border hairline bg-[var(--color-paper-dim)] flex items-center justify-center mb-2">
                            <i class="fa-solid fa-image text-[var(--color-steel)] text-2xl"></i>
                        </div>
                    @endif
                    <div class="flex items-center gap-2">
                        <input type="file" name="store_logo" accept="image/*" id="logo-input" class="flex-1 border hairline rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-[var(--color-red)]" data-crop="logo" data-aspect="1">
                        <x-admin.media-picker name="store_logo_path" :value="$settings['store_logo'] ?? ''" target="logo-preview" label="Media" />
                    </div>
                    @error('store_logo') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                    <p class="mt-1 text-xs text-[var(--color-steel)]">Max 2MB. PNG, JPG, or WebP.</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Favicon</label>
                    @if($settings['favicon'] ?? '')
                        <img src="{{ asset('storage/' . $settings['favicon']) }}" class="w-12 h-12 object-cover rounded-full mb-2 border hairline" id="favicon-preview">
                    @else
                        <div id="favicon-preview" class="w-12 h-12 rounded-full border hairline bg-[var(--color-paper-dim)] flex items-center justify-center mb-2">
                            <i class="fa-solid fa-image text-[var(--color-steel)] text-xl"></i>
                        </div>
                    @endif
                    <div class="flex items-center gap-2">
                        <input type="file" name="favicon" accept="image/*" id="favicon-input" class="flex-1 border hairline rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-[var(--color-red)]" data-crop="favicon" data-aspect="1">
                        <x-admin.media-picker name="favicon_path" :value="$settings['favicon'] ?? ''" target="favicon-preview" label="Media" />
                    </div>
                    @error('favicon') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                    <p class="mt-1 text-xs text-[var(--color-steel)]">Max 500KB. ICO, PNG, JPG, or WebP.</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Header Logo</label>
                    @if($settings['header_logo'] ?? $settings['store_logo'] ?? '')
                        <img src="{{ asset('storage/' . ($settings['header_logo'] ?? $settings['store_logo'])) }}" class="w-20 h-20 object-cover rounded-full mb-2 border hairline" id="header-logo-preview">
                    @else
                        <div id="header-logo-preview" class="w-20 h-20 rounded-full border hairline bg-[var(--color-paper-dim)] flex items-center justify-center mb-2">
                            <i class="fa-solid fa-image text-[var(--color-steel)] text-2xl"></i>
                        </div>
                    @endif
                    <div class="flex items-center gap-2">
                        <input type="file" name="header_logo" accept="image/*" id="header-logo-input" class="flex-1 border hairline rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-[var(--color-red)]" data-crop="logo" data-aspect="1">
                        <x-admin.media-picker name="header_logo_path" :value="$settings['header_logo'] ?? ''" target="header-logo-preview" label="Media" />
                    </div>
                    @error('header_logo') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                    <p class="mt-1 text-xs text-[var(--color-steel)]">Optional — overrides the Store Logo in the site header.</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Footer Logo</label>
                    @if($settings['footer_logo'] ?? $settings['store_logo'] ?? '')
                        <img src="{{ asset('storage/' . ($settings['footer_logo'] ?? $settings['store_logo'])) }}" class="w-20 h-20 object-cover rounded-full mb-2 border hairline" id="footer-logo-preview">
                    @else
                        <div id="footer-logo-preview" class="w-20 h-20 rounded-full border hairline bg-[var(--color-paper-dim)] flex items-center justify-center mb-2">
                            <i class="fa-solid fa-image text-[var(--color-steel)] text-2xl"></i>
                        </div>
                    @endif
                    <div class="flex items-center gap-2">
                        <input type="file" name="footer_logo" accept="image/*" id="footer-logo-input" class="flex-1 border hairline rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-[var(--color-red)]" data-crop="logo" data-aspect="1">
                        <x-admin.media-picker name="footer_logo_path" :value="$settings['footer_logo'] ?? ''" target="footer-logo-preview" label="Media" />
                    </div>
                    @error('footer_logo') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                    <p class="mt-1 text-xs text-[var(--color-steel)]">Optional — overrides the Store Logo in the site footer.</p>
                </div>
            </div>
        </div>

        {{-- SEO --}}
        <div class="bg-[var(--color-paper)] rounded-lg border hairline p-6" id="seo">
            <h2 class="font-semibold text-[var(--color-ink)] mb-1 flex items-center"><i class="fa-solid fa-magnifying-glass mr-2 text-[var(--color-red)]"></i> SEO Settings</h2>
            <p class="text-xs text-[var(--color-steel)] mb-4">Metadata shown in search engines and social shares.</p>
            <div class="grid grid-cols-1 gap-4">
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Meta Title</label>
                    <input type="text" name="meta_title" value="{{ old('meta_title', $settings['meta_title'] ?? '') }}" class="w-full border hairline rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
                    @error('meta_title') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Meta Description</label>
                    <textarea name="meta_description" rows="2" class="w-full border hairline rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">{{ old('meta_description', $settings['meta_description'] ?? '') }}</textarea>
                    @error('meta_description') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Meta Keywords</label>
                    <input type="text" name="meta_keywords" value="{{ old('meta_keywords', $settings['meta_keywords'] ?? '') }}" placeholder="ecommerce, shop" class="w-full border hairline rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
                    @error('meta_keywords') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        {{-- Social --}}
        <div class="bg-[var(--color-paper)] rounded-lg border hairline p-6" id="social">
            <h2 class="font-semibold text-[var(--color-ink)] mb-1 flex items-center"><i class="fa-solid fa-share-nodes mr-2 text-[var(--color-red)]"></i> Social Media</h2>
            <p class="text-xs text-[var(--color-steel)] mb-4">Links to your social profiles.</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1"><i class="fa-brands fa-facebook text-[var(--color-red)] mr-1"></i>Facebook URL</label>
                    <input type="url" name="facebook_url" value="{{ old('facebook_url', $settings['facebook_url'] ?? '') }}" class="w-full border hairline rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
                    @error('facebook_url') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1"><i class="fa-brands fa-instagram text-[var(--color-red)] mr-1"></i>Instagram URL</label>
                    <input type="url" name="instagram_url" value="{{ old('instagram_url', $settings['instagram_url'] ?? '') }}" class="w-full border hairline rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
                    @error('instagram_url') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1"><i class="fa-brands fa-x-twitter text-[var(--color-ink)] mr-1"></i>Twitter URL</label>
                    <input type="url" name="twitter_url" value="{{ old('twitter_url', $settings['twitter_url'] ?? '') }}" class="w-full border hairline rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
                    @error('twitter_url') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1"><i class="fa-brands fa-youtube text-[var(--color-red)] mr-1"></i>YouTube URL</label>
                    <input type="url" name="youtube_url" value="{{ old('youtube_url', $settings['youtube_url'] ?? '') }}" class="w-full border hairline rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
                    @error('youtube_url') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1"><i class="fa-brands fa-tiktok text-[var(--color-ink)] mr-1"></i>TikTok URL</label>
                    <input type="url" name="tiktok_url" value="{{ old('tiktok_url', $settings['tiktok_url'] ?? '') }}" class="w-full border hairline rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
                    @error('tiktok_url') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <div class="sticky bottom-0 bg-[var(--color-paper)] border-t hairline p-4 flex justify-end">
            <button type="submit" class="bg-[var(--color-red)] text-white px-6 py-3 rounded-lg font-semibold hover:bg-[var(--color-red-dark)] flex items-center">
                <i class="fa-solid fa-save mr-2"></i> Save Settings
            </button>
        </div>
    </form>
</div>
@push('scripts')
<link href="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.js"></script>

<script nonce="{{ $cspNonce }}">
    // Image cropper for logo and favicon
    document.addEventListener('DOMContentLoaded', function () {
        const cropInputs = document.querySelectorAll('input[type="file"][data-crop]');

        cropInputs.forEach(input => {
            input.addEventListener('change', function (e) {
                const file = e.target.files[0];
                if (!file) return;

                // Validate file type
                const validTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/x-icon', ];
                if (!validTypes.includes(file.type)) {
                    showToast('Please select a valid image file (JPEG, PNG, WebP, GIF, ICO, or HEIC/HEIF).', 'error');
                    this.value = '';
                    return;
                }

                // Validate file size
                const maxSize = this.dataset.crop === 'favicon' ? 500 * 1024 : 2 * 1024 * 1024;
                if (file.size > maxSize) {
                    showToast(`File size must be less than ${maxSize / 1024}KB.`, 'error');
                    this.value = '';
                    return;
                }

                // Create cropper modal
                showCropperModal(file, this);
            });
        });

        function showCropperModal(file, inputElement) {
            const aspectRatio = parseFloat(inputElement.dataset.aspect) || 1;
            const fieldName = inputElement.dataset.crop;

            // Create modal
            const modal = document.createElement('div');
            modal.className = 'fixed inset-0 z-50 flex items-center justify-center bg-[var(--color-ink)]/80';
            modal.innerHTML = `
                <div class="bg-[var(--color-paper)] rounded-lg max-w-4xl w-full mx-4 max-h-[90vh] flex flex-col overflow-hidden">
                    <div class="flex items-center justify-between p-4 border-b hairline">
                        <h3 class="font-semibold text-[var(--color-ink)]">Crop ${fieldName.charAt(0).toUpperCase() + fieldName.slice(1)}</h3>
                        <button type="button" class="crop-close p-2 rounded-full" aria-label="Close">
                            <i class="fa-solid fa-xmark text-xl"></i>
                        </button>
                    </div>
                    <div class="p-4 overflow-auto flex-1">
                        <div class="text-center">
                            <img id="cropper-image" src="" alt="Crop preview">
                        </div>
                    </div>
                    <div class="p-4 border-t hairline bg-[var(--color-paper-dim)]">
                        <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                            <div class="flex items-center gap-2">
                                <span class="text-xs text-[var(--color-steel)]">Zoom:</span>
                                <input type="range" id="cropper-zoom" min="0.1" max="3" step="0.1" value="1" class="w-32" aria-label="Zoom">
                                <span id="cropper-zoom-value" class="text-xs text-[var(--color-ink)] w-10 text-right">100%</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" class="crop-rotate-left p-2 hover:bg-[var(--color-paper)] rounded border hairline" aria-label="Rotate left" title="Rotate left"><i class="fa-solid fa-rotate-left"></i></button>
                                <button type="button" class="crop-rotate-right p-2 hover:bg-[var(--color-paper)] rounded border hairline" aria-label="Rotate right" title="Rotate right"><i class="fa-solid fa-rotate-right"></i></button>
                                <button type="button" class="crop-flip-h p-2 hover:bg-[var(--color-paper)] rounded border hairline" aria-label="Flip horizontal" title="Flip horizontal"><i class="fa-solid fa-arrows-left-right"></i></button>
                                <button type="button" class="crop-flip-v p-2 hover:bg-[var(--color-paper)] rounded border hairline" aria-label="Flip vertical" title="Flip vertical"><i class="fa-solid fa-arrows-up-down"></i></button>
                                <button type="button" class="crop-reset p-2 hover:bg-[var(--color-paper)] rounded border hairline" aria-label="Reset" title="Reset"><i class="fa-solid fa-arrow-rotate-left"></i></button>
                            </div>
                        </div>
                        <div class="flex justify-end gap-3">
                            <button type="button" class="crop-cancel px-4 py-2 border rounded-lg text-sm font-medium text-[var(--color-ink-soft)]">Cancel</button>
                            <button type="button" class="crop-apply bg-[var(--color-red)] text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-[var(--color-red-dark)]">Apply Crop</button>
                        </div>
                    </div>
                </div>
            `;

            document.body.appendChild(modal);

            const img = modal.querySelector('#cropper-image');
            const url = URL.createObjectURL(file);
            img.src = url;

            // Initialize cropper after image loads
            img.onload = function () {
                const cropper = new Cropper(img, {
                    aspectRatio: aspectRatio,
                    viewMode: 1,
                    autoCropArea: 1,
                    responsive: true,
                    restore: false,
                    guides: true,
                    center: true,
                    highlight: false,
                    cropBoxMovable: true,
                    cropBoxResizable: true,
                    toggleDragModeOnDblclick: false,
                    zoomable: true,
                    rotatable: true,
                    scalable: true,
                });

                modal._cropper = cropper;
                modal._file = file;
                modal._inputElement = inputElement;
                modal._objectUrl = url;

                // Zoom control
                const zoomInput = modal.querySelector('#cropper-zoom');
                const zoomValue = modal.querySelector('#cropper-zoom-value');
                if (zoomInput && zoomValue) {
                    zoomInput.addEventListener('input', function () {
                        const zoom = parseFloat(this.value);
                        cropper.zoomTo(zoom);
                        zoomValue.textContent = Math.round(zoom * 100) + '%';
                    });
                }

                modal.querySelector('.crop-rotate-left')?.addEventListener('click', function () {
                    cropper.rotate(-45);
                });

                modal.querySelector('.crop-rotate-right')?.addEventListener('click', function () {
                    cropper.rotate(45);
                });

                modal.querySelector('.crop-flip-h')?.addEventListener('click', function () {
                    const scaleX = cropper.getImageData().scaleX || 1;
                    cropper.scaleX(-scaleX);
                });

                modal.querySelector('.crop-flip-v')?.addEventListener('click', function () {
                    const scaleY = cropper.getImageData().scaleY || 1;
                    cropper.scaleY(-scaleY);
                });

                modal.querySelector('.crop-reset')?.addEventListener('click', function () {
                    cropper.reset();
                    if (zoomInput) {
                        zoomInput.value = 1;
                        zoomValue.textContent = '100%';
                    }
                });
            };

            // Close modal handlers
            const closeModal = () => {
                if (modal._cropper) {
                    modal._cropper.destroy();
                }
                URL.revokeObjectURL(modal._objectUrl);
                modal.remove();
            };

            modal.querySelector('.crop-close').addEventListener('click', closeModal);
            modal.querySelector('.crop-cancel').addEventListener('click', closeModal);

            // Apply crop
            modal.querySelector('.crop-apply').addEventListener('click', function () {
                if (!modal._cropper) return;

                const canvas = modal._cropper.getCroppedCanvas({
                    width: fieldName === 'favicon' ? 64 : 400,
                    height: fieldName === 'favicon' ? 64 : 400,
                    imageSmoothingEnabled: true,
                    imageSmoothingQuality: 'high',
                });

                canvas.toBlob(function (blob) {
                    const croppedFile = new File([blob], file.name, {
                        type: fieldName === 'favicon' ? 'image/png' : file.type,
                        lastModified: Date.now(),
                    });

                    const dataTransfer = new DataTransfer();
                    dataTransfer.items.add(croppedFile);
                    inputElement.files = dataTransfer.files;

                    const previewId = inputElement.id.replace('-input', '-preview');
                    const preview = document.getElementById(previewId);
                    if (preview) {
                        if (preview.tagName === 'IMG') {
                            preview.src = URL.createObjectURL(croppedFile);
                        } else {
                            const newImg = document.createElement('img');
                            newImg.src = URL.createObjectURL(croppedFile);
                            newImg.className = preview.className;
                            newImg.alt = preview.alt || '';
                            newImg.id = preview.id;
                            preview.replaceWith(newImg);
                        }
                    }

                    closeModal();
                }, fieldName === 'favicon' ? 'image/png' : file.type, 0.95);
            });

            modal.addEventListener('click', function (e) {
                if (e.target === modal) {
                    closeModal();
                }
            });
        }
    });
</script>
@endpush
@endsection
