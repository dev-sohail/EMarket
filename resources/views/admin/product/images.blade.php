@extends('layouts.admin')

@section('title', 'Manage Product Images')

@section('header')
<div class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <nav class="flex items-center gap-2 text-xs text-[var(--color-steel)] mb-1">
            <a href="{{ route('admin.products.index') }}" class="hover:text-[var(--color-ink)] transition">Products</a>
            <i class="fa-solid fa-chevron-right text-[0.6rem]"></i>
            <span class="text-[var(--color-ink-soft)]">{{ $product->name }}</span>
        </nav>
        <h1 class="font-display text-2xl font-bold text-[var(--color-ink)]">Images</h1>
        <p class="text-sm text-[var(--color-steel)] mt-1">
            {{ $product->images->count() }} image{{ $product->images->count() === 1 ? '' : 's' }} uploaded
            @if($product->images->firstWhere('is_primary', true))
                &middot; the primary image is used as the catalogue thumbnail.
            @endif
        </p>
    </div>
    <div class="flex items-center gap-3">
        <a href="{{ route('admin.products.edit', $product->getKey()) }}" class="px-4 py-2 rounded-lg border hairline text-sm font-medium text-[var(--color-ink)] hover:bg-[var(--color-paper-dim)] transition">
            Back to Product
        </a>
        <a href="{{ route('admin.products.index') }}" class="text-sm text-[var(--color-steel)] hover:text-[var(--color-ink)] transition">All Products</a>
    </div>
</div>
@endsection

@section('content')
<form method="POST" action="{{ route('admin.products.images.store', $product->getKey()) }}" enctype="multipart/form-data" class="bg-[var(--color-paper)] rounded-lg border hairline p-6 mb-6">
    @csrf
    <div class="flex items-center justify-between mb-4">
        <h2 class="font-semibold text-[var(--color-ink)]">Upload Images</h2>
        <span class="text-xs text-[var(--color-steel)]">JPEG, PNG, JPG, GIF, WebP, HEIC, HEIF &middot; max 5 MB each</span>
    </div>

    <div id="upload-zone" class="border-2 border-dashed border-[var(--color-line)] rounded-lg p-8 text-center cursor-pointer hover:border-[var(--color-red)] transition relative">
        <input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/jpg,image/gif,image/webp,image/heic,image/heif" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" id="file-input">
        <div id="upload-placeholder">
            <div class="w-12 h-12 mx-auto rounded-full bg-[var(--color-paper-dim)] flex items-center justify-center mb-3">
                <i class="fa-solid fa-cloud-arrow-up text-lg text-[var(--color-steel)]"></i>
            </div>
            <p class="text-sm text-[var(--color-ink)] font-medium">Drag & drop images here, or click to browse</p>
            <p class="text-xs text-[var(--color-steel)] mt-1">Recommended size 800 &times; 800 px</p>
        </div>
        <div id="upload-preview" class="hidden">
            <div class="grid grid-cols-4 sm:grid-cols-6 gap-2" id="preview-grid"></div>
            <p class="text-sm text-[var(--color-steel)] mt-3"><span id="file-count">0</span> file(s) selected</p>
        </div>
    </div>
    @error('images') <p class="mt-2 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
    @error('images.*') <p class="mt-2 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
    @error('images_path') <p class="mt-2 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror

    <div class="mt-4 pt-4 border-t hairline">
        <p class="text-sm font-medium text-[var(--color-ink)] mb-2">Or pick from the Media Library</p>
        <x-admin.media-picker name="images_path[]" :multiple="true" label="Choose from Media" />
    </div>

    <div class="flex items-center justify-between mt-4">
        <button type="button" id="clear-files" class="hidden px-4 py-2 bg-[var(--color-paper-dim)] text-[var(--color-ink)] text-sm font-medium rounded-lg hover:bg-[var(--color-line)] transition">Clear</button>
        <button type="submit" id="upload-btn" class="ml-auto bg-[var(--color-red)] text-white py-2.5 px-6 rounded-lg font-medium hover:bg-[var(--color-red-dark)] transition disabled:opacity-50 disabled:cursor-not-allowed" disabled>Upload Images</button>
    </div>
</form>

<div class="bg-[var(--color-paper)] rounded-lg border hairline p-6">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <h2 class="font-semibold text-[var(--color-ink)]">Current Images</h2>

        <div class="flex items-center gap-3">
            <button type="button" data-action="selectAllImages" class="text-xs text-[var(--color-steel)] hover:text-[var(--color-ink)] transition">Select all</button>
            <form method="POST" action="{{ route('admin.products.images.bulk-delete', $product->getKey()) }}" id="bulk-delete-form" data-confirm="Delete the selected images? This cannot be undone." class="hidden">
                @csrf
                @method('DELETE')
            </form>
            <button type="submit" form="bulk-delete-form" id="bulk-delete-btn" class="hidden px-4 py-2 bg-[var(--color-red)] text-white text-sm font-medium rounded-lg hover:bg-[var(--color-red-dark)] transition">Delete Selected</button>
        </div>
    </div>

    <div id="sortable-grid" class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        @forelse($product->images ?? [] as $img)
            <div class="relative border hairline rounded-lg overflow-hidden group" data-id="{{ $img->getKey() }}">
                <div class="relative">
                    <img src="{{ asset('storage/' . $img->path) }}" class="w-full h-48 object-cover cursor-move" alt="{{ $img->alt_text }}">
                    <div class="absolute top-2 left-2">
                        <input type="checkbox" class="image-checkbox rounded border-[var(--color-line)] text-[var(--color-red)] focus:ring-[var(--color-red)]" name="image_ids[]" form="bulk-delete-form" value="{{ $img->getKey() }}" aria-label="Select image">
                    </div>
                    @if($img->is_primary)
                        <span class="absolute top-2 right-2 bg-[var(--color-red)] text-white text-xs px-2 py-1 rounded font-medium">Primary</span>
                    @endif
                </div>
                <div class="p-3 bg-[var(--color-paper)]">
                    <p class="text-xs text-[var(--color-steel)] truncate">{{ $img->alt_text ?: 'No alt text' }}</p>
                    <div class="flex gap-2 mt-2">
                        <form method="POST" action="{{ route('admin.products.images.toggle-public', [$product->getKey(), $img->getKey()]) }}" class="flex-1">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="w-full text-xs px-2 py-1.5 rounded transition {{ $img->is_public ? 'bg-[var(--color-sale)]/10 text-[var(--color-sale)] hover:bg-[var(--color-sale)]/20' : 'bg-[var(--color-paper-dim)] text-[var(--color-ink)] hover:bg-[var(--color-line)]' }}">
                                {{ $img->is_public ? '<i class="fa-solid fa-eye mr-1"></i> Public' : '<i class="fa-solid fa-eye-slash mr-1"></i> Private' }}
                            </button>
                        </form>
                        <button type="button" data-action="cropImage" data-image-id="{{ $img->getKey() }}" data-image-url="{{ asset('storage/' . $img->path) }}" class="flex-1 text-xs bg-[var(--color-paper-dim)] text-[var(--color-ink)] px-2 py-1.5 rounded hover:bg-[var(--color-line)] transition">
                            <i class="fa-solid fa-crop mr-1"></i> Crop
                        </button>
                        <form method="POST" action="{{ route('admin.products.images.rotate', [$product->getKey(), $img->getKey()]) }}" class="flex-1">
                            @csrf
                            <button type="submit" class="w-full text-xs bg-[var(--color-paper-dim)] text-[var(--color-ink)] px-2 py-1.5 rounded hover:bg-[var(--color-line)] transition">
                                <i class="fa-solid fa-rotate-right mr-1"></i> Rotate
                            </button>
                        </form>
                        @if(!$img->is_primary)
                            <form method="POST" action="{{ route('admin.products.images.primary', [$product->getKey(), $img->getKey()]) }}" class="flex-1">
                                @csrf
                                <button type="submit" class="w-full text-xs bg-[var(--color-paper-dim)] text-[var(--color-ink)] px-2 py-1.5 rounded hover:bg-[var(--color-line)] transition">Set Primary</button>
                            </form>
                        @else
                            <span class="flex-1 text-center text-xs text-[var(--color-steel)] py-1.5">In use as thumbnail</span>
                        @endif
                        <form method="POST" action="{{ route('admin.products.images.destroy', [$product->getKey(), $img->getKey()]) }}" data-confirm="Delete this image?" class="{{ $img->is_primary ? 'w-full' : 'flex-1' }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-full text-xs text-[var(--color-red)] hover:text-[var(--color-red-dark)] px-2 py-1.5 rounded hover:bg-[var(--color-red)]/5 transition">Delete</button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full py-12 text-center">
                <div class="w-12 h-12 mx-auto rounded-full bg-[var(--color-paper-dim)] flex items-center justify-center mb-3">
                    <i class="fa-regular fa-images text-[var(--color-steel)]"></i>
                </div>
                <p class="text-sm font-medium text-[var(--color-ink)]">No images uploaded yet</p>
                <p class="text-sm text-[var(--color-steel)] mt-1">Upload at least one image above so this product has a thumbnail in the catalogue.</p>
            </div>
        @endforelse
    </div>

    @if($product->images->count() > 0)
        <div class="mt-4 p-3 bg-[var(--color-paper-dim)] rounded-lg text-xs text-[var(--color-steel)]">
            <i class="fa-solid fa-circle-info mr-1"></i> Drag images to reorder. The first image is the default; the primary badge marks the catalogue thumbnail.
        </div>
    @endif
</div>

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.css" rel="stylesheet">
@endpush
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.js"></script>
<script nonce="{{ $cspNonce }}">
document.addEventListener('DOMContentLoaded', function() {
    const fileInput = document.getElementById('file-input');
    const uploadZone = document.getElementById('upload-zone');
    const previewGrid = document.getElementById('preview-grid');
    const uploadPlaceholder = document.getElementById('upload-placeholder');
    const uploadPreview = document.getElementById('upload-preview');
    const fileCount = document.getElementById('file-count');
    const clearBtn = document.getElementById('clear-files');
    const uploadBtn = document.getElementById('upload-btn');

    if (fileInput) {
        let selectedFiles = [];

        fileInput.addEventListener('change', function(e) {
            selectedFiles = Array.from(e.target.files);
            updatePreview();
        });

        uploadZone.addEventListener('dragover', function(e) {
            e.preventDefault();
            uploadZone.classList.add('border-[var(--color-red)]', 'bg-[var(--color-red)]/5');
        });

        uploadZone.addEventListener('dragleave', function(e) {
            e.preventDefault();
            uploadZone.classList.remove('border-[var(--color-red)]', 'bg-[var(--color-red)]/5');
        });

        uploadZone.addEventListener('drop', function(e) {
            e.preventDefault();
            uploadZone.classList.remove('border-[var(--color-red)]', 'bg-[var(--color-red)]/5');
            selectedFiles = Array.from(e.dataTransfer.files).filter(f => f.type.startsWith('image/'));
            updatePreview();
        });

        function updatePreview() {
            if (selectedFiles.length > 0) {
                uploadPlaceholder.classList.add('hidden');
                uploadPreview.classList.remove('hidden');
                clearBtn.classList.remove('hidden');
                uploadBtn.disabled = false;
                fileCount.textContent = selectedFiles.length;
                previewGrid.innerHTML = '';
                selectedFiles.forEach(file => {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const div = document.createElement('div');
                        div.className = 'relative';
                        div.innerHTML = '<img src="' + e.target.result + '" class="w-full h-24 object-cover rounded border hairline">';
                        previewGrid.appendChild(div);
                    };
                    reader.readAsDataURL(file);
                });
            } else {
                uploadPlaceholder.classList.remove('hidden');
                uploadPreview.classList.add('hidden');
                clearBtn.classList.add('hidden');
                // A library pick alone is still a valid submission.
                uploadBtn.disabled = !hasPickedMedia();
                fileInput.value = '';
            }
        }

        clearBtn.addEventListener('click', function() {
            selectedFiles = [];
            updatePreview();
        });
    }

    // The Media picker appends one hidden input per selected file; keep the
    // upload button enabled whenever the library selection is non-empty.
    const mediaPicker = document.querySelector('[data-media-picker]');

    function hasPickedMedia() {
        return mediaPicker ? mediaPicker.querySelectorAll('input[name="images_path[]"]').length > 0 : false;
    }

    if (mediaPicker) {
        new MutationObserver(function() {
            uploadBtn.disabled = !(hasPickedMedia() || (fileInput && fileInput.files.length > 0));
        }).observe(mediaPicker, { childList: true, subtree: true });
    }

    const checkboxes = document.querySelectorAll('.image-checkbox');
    const bulkDeleteBtn = document.getElementById('bulk-delete-btn');

    function checkedBoxes() {
        return Array.from(document.querySelectorAll('.image-checkbox:checked'));
    }

    function updateBulkDelete() {
        bulkDeleteBtn.classList.toggle('hidden', checkedBoxes().length === 0);
    }

    checkboxes.forEach(cb => cb.addEventListener('change', updateBulkDelete));

    const sortableGrid = document.getElementById('sortable-grid');

    if (sortableGrid) {
        let draggedItem = null;

        sortableGrid.querySelectorAll('.group').forEach(item => {
            item.setAttribute('draggable', 'true');
        });

        sortableGrid.addEventListener('dragstart', function(e) {
            const item = e.target.closest('.group');
            if (!item) return;

            draggedItem = item;
            item.classList.add('opacity-40');
        });

        sortableGrid.addEventListener('dragend', function() {
            if (!draggedItem) return;

            draggedItem.classList.remove('opacity-40');
            draggedItem = null;
            saveOrder();
        });

        sortableGrid.addEventListener('dragover', function(e) {
            e.preventDefault();
            if (!draggedItem) return;

            const afterElement = getDragAfterElement(sortableGrid, e.clientY);

            if (afterElement == null) {
                sortableGrid.appendChild(draggedItem);
            } else {
                sortableGrid.insertBefore(draggedItem, afterElement);
            }
        });

        function getDragAfterElement(container, y) {
            const draggableElements = [...container.querySelectorAll('.group:not(.opacity-40)')];

            return draggableElements.reduce((closest, child) => {
                const box = child.getBoundingClientRect();
                const offset = y - box.top - box.height / 2;

                if (offset < 0 && offset > closest.offset) {
                    return { offset: offset, element: child };
                }

                return closest;
            }, { offset: Number.NEGATIVE_INFINITY }).element;
        }

        function saveOrder() {
            const ids = Array.from(sortableGrid.querySelectorAll('.group')).map(item => item.dataset.id);

            fetch('{{ route('admin.products.images.reorder', $product->getKey()) }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ images: ids })
            }).then(response => {
                if (!response.ok) throw new Error('reorder failed');
                showToast('Image order saved.');
            }).catch(() => {
                showToast('Could not save the new order. Reload and try again.', 'error');
            });
        }
    }

    // Cropper modal functionality
    const cropModal = document.createElement('div');
    cropModal.className = 'fixed inset-0 z-50 hidden';
    cropModal.innerHTML = `
        <div class="fixed inset-0 bg-black/80" data-crop-close></div>
        <div class="fixed inset-0 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="bg-white rounded-lg shadow-xl max-w-4xl w-full max-h-[90vh] flex flex-col">
                <div class="p-4 border-b flex items-center justify-between">
                    <h3 class="text-lg font-semibold">Crop Image</h3>
                    <button type="button" data-crop-close class="text-[var(--color-steel)] hover:text-[var(--color-ink)] text-2xl">&times;</button>
                </div>
                <div class="p-4 flex-1 overflow-auto flex flex-col">
                    <div class="relative" style="max-height: 60vh;">
                        <img id="cropper-image" src="" alt="Crop preview" style="max-width: 100%;">
                    </div>
                    <div class="mt-4 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-2">
                            <button type="button" id="crop-zoom-in" class="px-3 py-1 bg-[var(--color-paper-dim)] rounded hover:bg-[var(--color-line)] text-sm">Zoom In</button>
                            <button type="button" id="crop-zoom-out" class="px-3 py-1 bg-[var(--color-paper-dim)] rounded hover:bg-[var(--color-line)] text-sm">Zoom Out</button>
                            <button type="button" id="crop-rotate" class="px-3 py-1 bg-[var(--color-paper-dim)] rounded hover:bg-[var(--color-line)] text-sm">Rotate 90°</button>
                            <button type="button" id="crop-flip-h" class="px-3 py-1 bg-[var(--color-paper-dim)] rounded hover:bg-[var(--color-line)] text-sm">Flip H</button>
                            <button type="button" id="crop-flip-v" class="px-3 py-1 bg-[var(--color-paper-dim)] rounded hover:bg-[var(--color-line)] text-sm">Flip V</button>
                            <button type="button" id="crop-reset" class="px-3 py-1 bg-[var(--color-paper-dim)] rounded hover:bg-[var(--color-line)] text-sm">Reset</button>
                        </div>
                        <div class="flex gap-2">
                            <button type="button" data-crop-close class="px-4 py-2 bg-[var(--color-paper-dim)] text-[var(--color-ink-soft)] rounded hover:bg-[var(--color-line)]">Cancel</button>
                            <button type="button" id="crop-save" class="px-4 py-2 bg-[var(--color-red)] text-white rounded hover:bg-[var(--color-red-dark)]">Save Crop</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    document.body.appendChild(cropModal);

    let cropper = null;
    let currentImageId = null;
    let currentImageElement = null;

    function openCropper(imageId, imageUrl) {
        currentImageId = imageId;
        currentImageElement = document.querySelector('[data-id="' + imageId + '"] img');
        const cropperImage = document.getElementById('cropper-image');
        cropperImage.src = imageUrl;
        cropModal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';

        if (cropper) {
            cropper.destroy();
        }
        cropper = new Cropper(cropperImage, {
            aspectRatio: NaN,
            viewMode: 1,
            dragMode: 'crop',
            responsive: true,
            restore: true,
            guides: true,
            center: true,
            highlight: true,
            cropBoxMovable: true,
            cropBoxResizable: true,
            toggleDragModeOnDblclick: true,
        });
    }

    function closeCropper() {
        cropModal.classList.add('hidden');
        document.body.style.overflow = '';
        if (cropper) {
            cropper.destroy();
            cropper = null;
        }
        currentImageId = null;
        currentImageElement = null;
    }

    cropModal.querySelectorAll('[data-crop-close]').forEach(btn => {
        btn.addEventListener('click', closeCropper);
    });

    document.getElementById('crop-zoom-in').addEventListener('click', function() {
        if (cropper) cropper.zoom(0.1);
    });
    document.getElementById('crop-zoom-out').addEventListener('click', function() {
        if (cropper) cropper.zoom(-0.1);
    });
    document.getElementById('crop-rotate').addEventListener('click', function() {
        if (cropper) cropper.rotate(90);
    });
    document.getElementById('crop-flip-h').addEventListener('click', function() {
        if (cropper) cropper.scaleX(-cropper.getData().scaleX || -1);
    });
    document.getElementById('crop-flip-v').addEventListener('click', function() {
        if (cropper) cropper.scaleY(-cropper.getData().scaleY || -1);
    });
    document.getElementById('crop-reset').addEventListener('click', function() {
        if (cropper) cropper.reset();
    });

    document.getElementById('crop-save').addEventListener('click', function() {
        if (!cropper || !currentImageId) return;

        const canvas = cropper.getCroppedCanvas();
        if (!canvas) return;

        const cropData = cropper.getData(true);
        const data = {
            x: cropData.x,
            y: cropData.y,
            width: cropData.width,
            height: cropData.height,
            rotate: cropData.rotate,
            scaleX: cropData.scaleX,
            scaleY: cropData.scaleY,
        };

        this.disabled = true;
        this.textContent = 'Saving...';

        fetch('{{ route('admin.products.images.crop', [$product->getKey(), ':id']) }}'.replace(':id', currentImageId), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json',
            },
            body: JSON.stringify({ crop_data: data })
        }).then(response => {
            if (!response.ok) throw new Error('Crop failed');
            return response.json();
        }).then(result => {
            closeCropper();
            showToast('Image cropped successfully.');
            if (currentImageElement && result.url) {
                currentImageElement.src = result.url + '?t=' + Date.now();
            }
        }).catch(err => {
            showToast('Failed to crop image: ' + err.message, 'error');
        }).finally(() => {
            this.disabled = false;
            this.textContent = 'Save Crop';
        });
    });

    // Open cropper on crop button click
    document.querySelectorAll('[data-action="cropImage"]').forEach(btn => {
        btn.addEventListener('click', function() {
            const imageId = this.dataset.imageId;
            const imageUrl = this.dataset.imageUrl;
            openCropper(imageId, imageUrl);
        });
    });

    // Toggle public/private status
    document.querySelectorAll('form[action*="toggle-public"]').forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const btn = this.querySelector('button[type="submit"]');
            const originalHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> Updating...';

            fetch(this.action, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({})
            }).then(response => {
                if (!response.ok) throw new Error('Toggle failed');
                return response.json();
            }).then(result => {
                showToast('Image visibility updated.');
                location.reload();
            }).catch(err => {
                showToast('Failed to update visibility: ' + err.message, 'error');
            }).finally(() => {
                btn.disabled = false;
                btn.innerHTML = originalHtml;
            });
        });
    });
});
</script>
@endpush
@endsection