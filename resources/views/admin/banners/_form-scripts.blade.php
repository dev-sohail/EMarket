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
const imagesList = document.getElementById('images-list');
const imagesField = document.getElementById('field-images');
const singleImageField = document.getElementById('field-image');
const addImageBtn = document.getElementById('add-image-btn');

const previewSurface = document.getElementById('live-preview-surface');
const previewSubtitle = document.getElementById('live-preview-subtitle');
const previewTitle = document.getElementById('live-preview-title');
const previewDescription = document.getElementById('live-preview-description');
const previewCtas = document.getElementById('live-preview-ctas');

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

const statusSelect = document.getElementById('status-select');
const scheduleStartField = document.getElementById('field-schedule-start');
const scheduleEndField = document.getElementById('field-schedule-end');

if (statusSelect && scheduleStartField && scheduleEndField) {
    const syncScheduleFields = function () {
        const show = statusSelect.value === 'schedule';
        scheduleStartField.classList.toggle('hidden', !show);
        scheduleEndField.classList.toggle('hidden', !show);
    };
    statusSelect.addEventListener('change', syncScheduleFields);
    syncScheduleFields();
}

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

function removeImage(index) {
    const item = document.getElementById('image-item-' + index);
    if (!item) return;
    const hiddenInput = item.querySelector('input[type="hidden"][name^="existing_images"]');
    if (hiddenInput) hiddenInput.disabled = true;
    item.classList.add('hidden');
    item.style.display = 'none';
}

// Delegated click handlers. The list element persists, so dynamically added rows are covered.
imagesList.addEventListener('click', function (event) {
    const btn = event.target.closest('button[data-action]');
    if (!btn) return;
    const action = btn.dataset.action;
    if (action === 'remove-image') {
        removeImage(btn.dataset.index);
    } else if (action === 'remove-dyn') {
        btn.closest('.group').remove();
    }
});

function addDynamicImage() {
    const count = imagesList.querySelectorAll('.group:not([style*="display: none"])').length;
    if (count >= 5) return;

    const idx = imageCounter++;
    const div = document.createElement('div');
    div.id = 'image-item-new-dyn-' + idx;
    div.className = 'group relative bg-[var(--color-paper)] border hairline border-dashed rounded-lg p-3 hover:border-[var(--color-line)] transition-colors';
    div.innerHTML = '' +
        '<div class="flex items-start gap-3">' +
        '  <div class="w-20 h-14 flex-shrink-0 rounded border hairline overflow-hidden bg-[var(--color-paper-dim)]">' +
        '    <img id="new-image-preview-dyn-' + idx + '" src="" alt="Preview" class="w-full h-full object-cover hidden">' +
        '  </div>' +
        '  <div class="mt-2 w-20">' +
        '    <div class="inline-flex" data-media-picker data-media-picker-multiple="0" data-media-picker-url="{{ route('admin.media.picker') }}" data-media-picker-name="images_path[]" data-media-picker-target="new-image-preview-dyn-' + idx + '" data-media-picker-accept="image">' +
        '      <input type="hidden" name="images_path[]" value="">' +
        '      <button type="button" class="media-picker-open inline-flex items-center gap-2 px-3 py-2 rounded-lg border hairline text-sm font-medium text-[var(--color-ink)] hover:bg-[var(--color-paper-dim)] transition">' +
        '        <i class="fa-solid fa-photo-film text-[var(--color-steel)]"></i>' +
        '        Choose Media' +
        '      </button>' +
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
    setupMediaPickers();
}

addImageBtn.addEventListener('click', addDynamicImage);

/**
 * Media picker is initialized globally by setupMediaPickers() in
 * resources/js/app.js (exposed as window.setupMediaPickers). Dynamic rows
 * added by addDynamicImage() call setupMediaPickers() to initialise their
 * picker buttons after insertion.
 */
applyPosition(currentPosition());
</script>
