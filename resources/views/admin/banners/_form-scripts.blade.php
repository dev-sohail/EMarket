<script nonce="{{ $cspNonce }}">
const BANNER_FIELDS = {
    homepage: {
        title: true, subtitle: true, description: true, image: false, color: false, url: true, cta: true, cta2: true, url2: true,
        sort: true, titleRequired: true, imageRequired: true,
        hintTitle: 'Homepage Hero Banner',
        hintDesc: 'Eyebrow, title, description and two CTA buttons with links, next to a multi-image carousel.',
    },
    promotional: {
        title: true, subtitle: false, description: true, image: true, color: false, url: true, cta: true, cta2: false, url2: false,
        sort: true, titleRequired: true, imageRequired: false,
        hintTitle: 'Promotional Banner',
        hintDesc: 'Mid-page banner with a single image behind the title and CTA.',
    },
    sale: {
        title: true, subtitle: false, description: true, image: false, color: true, url: true, cta: true, cta2: false, url2: false,
        sort: true, titleRequired: true, imageRequired: false,
        hintTitle: 'Sale Banner',
        hintDesc: 'Solid background colour with a text overlay. No image.',
    },
    footer: {
        title: true, subtitle: true, description: true, image: true, color: false, url: true, cta: true, cta2: false, url2: false,
        sort: true, titleRequired: true, imageRequired: false,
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
const mediaTypeSelect = document.getElementById('media-type');
const backgroundTypeSelect = document.getElementById('background-type');
const statusSelect = document.getElementById('status-select');
const scheduleStartField = document.getElementById('field-schedule-start');
const scheduleEndField = document.getElementById('field-schedule-end');

const previewSurface = document.getElementById('live-preview-surface');
const previewSubtitle = document.getElementById('live-preview-subtitle');
const previewTitle = document.getElementById('live-preview-title');
const previewDescription = document.getElementById('live-preview-description');
const previewCtas = document.getElementById('live-preview-ctas');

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

function mediaValue(name) {
    const input = document.querySelector('[data-media-picker-name="' + name + '"] input[type="hidden"]');
    return input ? input.value : '';
}

// Media pickers store a relative path, but a row can also hold a legacy
// `storage/` prefix or an absolute URL. Resolve it the same way the server
// does so the live preview never points at /storage/storage/... or a blank src.
function mediaUrl(path) {
    if (!path) return null;
    const value = String(path).replace(/\\\\/g, '/').trim();
    if (!value) return null;
    if (/^(https?:)?\/\//i.test(value) || value.startsWith('data:')) return value;
    return '{{ asset('storage') }}/' + value.replace(/^\/+/, '').replace(/^storage\//, '');
}

function renderPreview() {
    const config = BANNER_FIELDS[currentPosition()] || null;

    previewSurface.style.backgroundImage = '';
    previewSurface.style.backgroundColor = '';

    const backgroundType = backgroundTypeSelect ? backgroundTypeSelect.value : 'none';

    const backgroundUrl = mediaUrl(mediaValue('background_image'));

    if (backgroundType === 'image' && backgroundUrl) {
        previewSurface.style.backgroundImage = 'url("' + backgroundUrl + '")';
        previewSurface.style.backgroundSize = 'cover';
        previewSurface.style.backgroundPosition = 'center';
    } else {
        previewSurface.style.backgroundSize = '';
        previewSurface.style.backgroundPosition = '';
    }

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

// The start/end dates only mean something while the status is "Schedule", so
// they follow the status dropdown. Position no longer gates them: a "Schedule"
// status that showed no date fields was the contradiction this replaces.
function syncScheduleFields() {
    const show = !!statusSelect && statusSelect.value === 'schedule';

    if (scheduleStartField) scheduleStartField.classList.toggle('hidden', !show);
    if (scheduleEndField) scheduleEndField.classList.toggle('hidden', !show);
}

function syncMediaFields() {
    const position = currentPosition();
    const mediaType = mediaTypeSelect ? mediaTypeSelect.value : 'image';
    const backgroundType = backgroundTypeSelect ? backgroundTypeSelect.value : 'none';
    const isVideo = mediaType === 'video';
    const foregroundAllowed = position !== 'sale';

    toggleField('field-media-type', true);
    toggleField('field-background-type', true);
    toggleField('field-layout', true);
    toggleField('field-images', position === 'homepage' && !isVideo);
    toggleField('field-image', ['promotional', 'footer'].includes(position) && !isVideo);
    toggleField('field-video', isVideo && foregroundAllowed);
    toggleField('field-poster', isVideo && foregroundAllowed);
    toggleField('field-mobile-image', !isVideo && foregroundAllowed);
    toggleField('field-background-image', backgroundType === 'image');
    toggleField('field-background-video', backgroundType === 'video');
    toggleField('field-overlay', backgroundType !== 'none');
    toggleField('field-playback', isVideo || backgroundType === 'video');

    const config = BANNER_FIELDS[position];
    document.querySelectorAll('.image-required').forEach((el) => {
        el.style.display = config && config.imageRequired && !isVideo ? 'inline' : 'none';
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
    // Foreground media visibility follows the selected media type; background
    // media is available to every position through the shared banner renderer.
    toggleField('field-color', config.color);
    toggleField('field-url', config.url);
    toggleField('field-cta', config.cta);
    toggleField('field-cta2', config.cta2);
    toggleField('field-url2', config.url2);
    toggleField('field-sort', config.sort);
    syncMediaFields();

    document.querySelectorAll('.title-required').forEach((el) => {
        el.style.display = config.titleRequired ? 'inline' : 'none';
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

if (statusSelect) {
    statusSelect.addEventListener('change', syncScheduleFields);
    syncScheduleFields();
}

[mediaTypeSelect, backgroundTypeSelect].forEach((input) => {
    if (!input) return;
    input.addEventListener('change', function () {
        syncMediaFields();
        renderPreview();
    });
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

function removeImage(index) {
    const item = document.getElementById('image-item-' + index);
    if (!item) return;
    // Disabling the hidden field is what drops the image from the submission;
    // hiding the row alone would still post existing_images[index].
    const hiddenInput = item.querySelector('input[type="hidden"][name^="existing_images"]');
    if (hiddenInput) hiddenInput.disabled = true;
    item.classList.add('hidden');
    item.style.display = 'none';
}

// Delegated handler: the list persists, so it also covers rows the browser
// restores after a failed submission.
imagesList.addEventListener('click', function (event) {
    const btn = event.target.closest('button[data-action="remove-image"]');
    if (btn) removeImage(btn.dataset.index);
});

applyPosition(currentPosition());
</script>
