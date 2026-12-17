<script nonce="{{ $cspNonce }}">
const BANNER_FIELDS = {
    homepage: {
        title: true, subtitle: true, description: true, image: false, color: false, url: true, cta: true, cta2: true, url2: true,
        sort: true, schedule: true, titleRequired: true, imageRequired: true,
        hintTitle: 'Homepage Hero Banner',
        hintDesc: 'Eyebrow, title, description and two CTA buttons with links, next to a multi-image carousel.',
    },
    promotional: {
        title: true, subtitle: false, description: true, image: false, color: false, url: true, cta: true, cta2: false, url2: false,
        sort: true, schedule: true, titleRequired: true, imageRequired: true,
        hintTitle: 'Promotional Banner',
        hintDesc: 'Mid-page banner with multi-image carousel between sections.',
    },
    sale: {
        title: true, subtitle: false, description: true, image: true, color: true, url: true, cta: true, cta2: false, url2: false,
        sort: true, schedule: true, titleRequired: true, imageRequired: false,
        hintTitle: 'Sale Banner',
        hintDesc: 'Solid background colour with text overlay. Single image optional.',
    },
    footer: {
        title: true, subtitle: true, description: true, image: true, color: false, url: true, cta: true, cta2: false, url2: false,
        sort: true, schedule: false, titleRequired: true, imageRequired: false,
        hintTitle: 'Footer Banner',
        hintDesc: 'Full-width banner with the image on the right and text on the left.',
    },
};

const positionSelect = document.getElementById('position-select');
const hintBox = document.getElementById('position-hint');
const titleInput = document.getElementById('title-input');
const subtitleInput = document.getElementById('subtitle-input');
const descriptionInput = document.getElementById('description-input');
const ctaInput = document.getElementById('cta-input');
const cta2Input = document.getElementById('cta2-input');
const colorPicker = document.getElementById('color-picker');
const colorHex = document.getElementById('color-hex');
const colorPreview = document.getElementById('color-preview');
const imageInput = document.getElementById('image-input');
const imagePreview = document.getElementById('image-preview');
const imagesList = document.getElementById('images-list');
const imagesField = document.getElementById('field-images');
const singleImageField = document.getElementById('field-image');
const addImageBtn = document.getElementById('add-image-btn');

const previewSurface = document.getElementById('live-preview-surface');
const previewSubtitle = document.getElementById('live-preview-subtitle');
const previewTitle = document.getElementById('live-preview-title');
const previewDescription = document.getElementById('live-preview-description');
const previewCtas = document.getElementById('live-preview-ctas');

let selectedImageUrl = null;
let imageCounter = 0;

function toggleField(id, show) {
    const el = document.getElementById(id);
    if (el) el.classList.toggle('hidden', !show);
}

function currentPosition() {
    return positionSelect ? positionSelect.value : '';
}

function setText(el, value, fallback) {
    const text = (value || '').trim();
    el.textContent = text || fallback;
    el.classList.toggle('hidden', text === '' && fallback === null);
}

function renderPreview() {
    const config = BANNER_FIELDS[currentPosition()] || null;

    previewSurface.style.backgroundImage = '';
    previewSurface.style.backgroundColor = '';

    if (config && config.color && /^#[0-9A-Fa-f]{6}$/.test(colorHex.value)) {
        previewSurface.style.backgroundColor = colorHex.value;
    } else if (selectedImageUrl) {
        previewSurface.style.backgroundImage = `linear-gradient(rgba(0,0,0,.35), rgba(0,0,0,.35)), url("${selectedImageUrl}")`;
        previewSurface.style.backgroundSize = 'cover';
        previewSurface.style.backgroundPosition = 'center';
    } else {
        previewSurface.style.backgroundColor = '#2b2e33';
    }

    setText(previewSubtitle, subtitleInput.value, null);
    previewTitle.textContent = (titleInput.value || '').trim() || 'Banner title';

    const description = (descriptionInput.value || '').trim();
    previewDescription.textContent = description;
    previewDescription.classList.toggle('hidden', description === '');

    previewCtas.innerHTML = '';
    [ctaInput.value, cta2Input.value].forEach((value) => {
        const label = (value || '').trim();
        if (!label) return;
        const button = document.createElement('span');
        button.className = 'inline-flex items-center px-3 py-1 rounded text-[11px] font-semibold bg-white text-[var(--color-ink)]';
        button.textContent = label;
        previewCtas.appendChild(button);
    });
}

function applyPosition(position) {
    const config = BANNER_FIELDS[position];

    if (!config) {
        hintBox.classList.add('hidden');
        renderPreview();
        return;
    }

    toggleField('field-title', config.title);
    toggleField('field-subtitle', config.subtitle);
    toggleField('field-description', config.description);
    toggleField('field-images', position === 'homepage' || position === 'promotional');
    toggleField('field-image', position === 'sale' || position === 'footer');
    toggleField('field-color', config.color);
    toggleField('field-url', config.url);
    toggleField('field-cta', config.cta);
    toggleField('field-cta2', config.cta2);
    toggleField('field-url2', config.url2);
    toggleField('field-sort', config.sort);
    toggleField('field-schedule', config.schedule);
    toggleField('field-schedule-end', config.schedule);

    document.querySelectorAll('.title-required').forEach((el) => {
        el.style.display = config.titleRequired ? 'inline' : 'none';
    });
    document.querySelectorAll('.image-required').forEach((el) => {
        el.style.display = config.imageRequired ? 'inline' : 'none';
    });

    titleInput.required = config.titleRequired;

    document.getElementById('hint-title').textContent = config.hintTitle;
    document.getElementById('hint-desc').textContent = config.hintDesc;
    hintBox.classList.remove('hidden');

    renderPreview();
}

positionSelect.addEventListener('change', function () {
    applyPosition(this.value);
});

[titleInput, subtitleInput, descriptionInput, ctaInput, cta2Input].forEach((input) => {
    input.addEventListener('input', renderPreview);
});

function syncColor(value) {
    if (/^#[0-9A-Fa-f]{6}$/.test(value)) {
        colorPicker.value = value;
        colorPreview.style.backgroundColor = value;
    }
}

colorPicker.addEventListener('input', function () {
    colorHex.value = this.value;
    colorPreview.style.backgroundColor = this.value;
    renderPreview();
});

colorHex.addEventListener('input', function () {
    syncColor(this.value);
    renderPreview();
});

function previewNewImage(input, index) {
    const file = input.files[0];
    const preview = document.getElementById('new-image-preview-' + index);

    if (!file) {
        preview.innerHTML = '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>';
        return;
    }

    const reader = new FileReader();
    reader.onload = function (loadEvent) {
        preview.innerHTML = '<img src="' + loadEvent.target.result + '" alt="Preview" class="w-16 h-12 object-cover rounded border hairline">';
    };
    reader.readAsDataURL(file);
}

function previewReplaceImage(input, index) {
    const file = input.files[0];
    if (!file) return;

    const reader = new FileReader();
    reader.onload = function (loadEvent) {
        const item = document.getElementById('image-item-' + index);
        const img = item.querySelector('img');
        img.src = loadEvent.target.result;
    };
    reader.readAsDataURL(file);
}

function removeImage(index) {
    const item = document.getElementById('image-item-' + index);
    if (!item) return;
    const hiddenInput = item.querySelector('input[type="hidden"][name^="existing_images"]');
    const fileInput = item.querySelector('input[type="file"]');
    if (hiddenInput) hiddenInput.disabled = true;
    if (fileInput) fileInput.disabled = true;
    item.classList.add('hidden');
    item.style.display = 'none';
}

function replaceImage(index, btn) {
    const fileInput = btn.closest('#image-item-' + index).querySelector('input[type="file"]');
    if (fileInput) fileInput.click();
}

imageInput.addEventListener('change', function (event) {
    const file = event.target.files[0];

    if (!file) {
        imagePreview.classList.add('hidden');
        selectedImageUrl = null;
        renderPreview();
        return;
    }

    const reader = new FileReader();
    reader.onload = function (loadEvent) {
        selectedImageUrl = loadEvent.target.result;
        imagePreview.querySelector('img').src = selectedImageUrl;
        imagePreview.classList.remove('hidden');
        renderPreview();
    };
    reader.readAsDataURL(file);
});

addImageBtn.addEventListener('click', function () {
    const count = imagesList.querySelectorAll('.group:not([style*="display: none"])').length;
    if (count >= 5) return;

    const idx = imageCounter++;
    const div = document.createElement('div');
    div.id = 'image-item-new-dyn-' + idx;
    div.className = 'group relative bg-[var(--color-paper)] border hairline border-dashed rounded-lg p-3 hover:border-[var(--color-line)] transition-colors';
    div.innerHTML = '' +
        '<div class="flex items-start gap-3">' +
        '  <div class="w-20 h-14 flex-shrink-0 rounded border hairline relative overflow-hidden bg-[var(--color-paper-dim)]">' +
        '    <label class="absolute inset-0 w-full h-full cursor-pointer flex flex-col items-center justify-center gap-2 bg-[var(--color-paper-dim)]/50 hover:bg-[var(--color-paper-dim)]/80 transition-colors" for="new-image-dyn-' + idx + '">' +
        '      <svg class="w-8 h-8 text-[var(--color-steel)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>' +
        '      <span class="text-[10px] text-[var(--color-steel)] font-medium">Click to upload</span>' +
        '    </label>' +
        '    <input type="file" id="new-image-dyn-' + idx + '" name="images[]" accept="image/jpeg,image/png,image/jpg,image/gif,image/webp" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" data-action="preview-dyn-image" data-dyn-index="' + idx + '">' +
        '    <div class="absolute inset-0 w-full h-full flex items-center justify-center text-[var(--color-steel)] text-xs overflow-hidden hidden" id="preview-' + div.id + '">' +
        '      <img src="" alt="Preview" class="w-full h-full object-cover">' +
        '    </div>' +
        '  </div>' +
        '  <div class="flex-1 min-w-0 space-y-2">' +
        '    <div class="flex items-center gap-2">' +
        '      <label class="text-[10px] uppercase tracking-wider text-[var(--color-steel)] font-medium">Image ' + (idx + 1) + '</label>' +
        '      <span class="px-2 py-0.5 text-[10px] bg-[var(--color-ink-soft)]/10 text-[var(--color-ink-soft)] rounded">New</span>' +
        '    </div>' +
        '    <div class="flex items-center gap-3">' +
        '      <div class="w-28">' +
        '        <label class="block text-[10px] uppercase tracking-wider text-[var(--color-steel)] mb-1">Duration (ms)</label>' +
        '        <input type="number" name="image_timedelay[]" value="5000" min="1000" max="300000" step="1000" class="w-full border hairline rounded px-2 py-1.5 text-xs text-[var(--color-ink)] focus:ring-1 focus:ring-[var(--color-red)]" placeholder="5000">' +
        '      </div>' +
        '    </div>' +
        '  </div>' +
        '</div>';
    imagesList.appendChild(div);
});

function previewDynImage(input, divId) {
    const file = input.files[0];
    const group = input.closest('.group');
    const preview = group ? group.querySelector('[id^="preview-"]') : null;
    const label = preview ? preview.previousElementSibling : null;

    if (!file) {
        preview?.classList.add('hidden');
        label?.classList.remove('hidden');
        return;
    }

    const reader = new FileReader();
    reader.onload = function (loadEvent) {
        preview.innerHTML = '<img src="' + loadEvent.target.result + '" alt="Preview" class="w-full h-full object-cover">';
        preview.classList.remove('hidden');
        label?.classList.add('hidden');
    };
    reader.readAsDataURL(file);
}

function previewNewImage(input, index) {
    const item = document.getElementById('image-item-new-' + index);
    if (!item) return;
    const preview = item.querySelector('[id^="new-image-preview-"]');
    const label = preview ? preview.previousElementSibling : null;
    const file = input.files[0];

    if (!file) {
        preview?.classList.add('hidden');
        label?.classList.remove('hidden');
        return;
    }

    const reader = new FileReader();
    reader.onload = function (loadEvent) {
        preview.innerHTML = '<img src="' + loadEvent.target.result + '" alt="Preview" class="w-full h-full object-cover">';
        preview.classList.remove('hidden');
        label?.classList.add('hidden');
    };
    reader.readAsDataURL(file);
}

function previewReplaceImage(input, index) {
    const item = document.getElementById('image-item-' + index);
    if (!item) return;
    const img = item.querySelector('img');
    const file = input.files[0];

    if (!file) return;

    const reader = new FileReader();
    reader.onload = function (loadEvent) {
        img.src = loadEvent.target.result;
    };
    reader.readAsDataURL(file);
}

// Delegated handlers (no inline on* attributes, per CSP). The list element
// persists, so dynamically added rows are covered by the same listeners.
imagesList.addEventListener('change', function (event) {
    const input = event.target.closest('input[type="file"]');
    if (!input || !input.dataset.action) return;
    const action = input.dataset.action;
    if (action === 'preview-replace-image') {
        previewReplaceImage(input, input.dataset.index);
    } else if (action === 'preview-new-image') {
        previewNewImage(input, input.dataset.index);
    } else if (action === 'preview-dyn-image') {
        previewDynImage(input, input.dataset.dynIndex);
    }
});

imagesList.addEventListener('click', function (event) {
    const btn = event.target.closest('button[data-action]');
    if (!btn) return;
    const action = btn.dataset.action;
    if (action === 'remove-image') {
        removeImage(btn.dataset.index);
    } else if (action === 'replace-image') {
        replaceImage(btn.dataset.index, btn);
    } else if (action === 'remove-dyn') {
        removeDynImage(btn.closest('.group').id);
    }
});

applyPosition(currentPosition());
</script>