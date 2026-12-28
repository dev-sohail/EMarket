// Project JavaScript
//
// All interactive behaviour lives here rather than in inline <script> blocks or
// on* attributes. The app ships a nonce-based CSP with no 'unsafe-inline' and
// no 'unsafe-eval' (app/Http/Middleware/SecurityHeadersMiddleware.php), so
// inline scripts and inline event handlers are both blocked at the browser.
// Bundled assets are served from 'self', which the policy allows.
//
// Elements opt in with data-* attributes and are handled by one delegated
// listener each, so markup can be rendered in a loop without re-binding.

window.showToast = (function () {
    var container = null;
    function getContainer() {
        if (container && document.body.contains(container)) return container;
        container = document.createElement('div');
        container.id = 'toast-container';
        container.style.cssText = 'position:fixed;top:1rem;right:1rem;z-index:9999;display:flex;flex-direction:column;gap:0.5rem;max-width:24rem;pointer-events:none;';
        document.body.appendChild(container);
        return container;
    }

    var icons = {
        success: 'fa-circle-check',
        error: 'fa-circle-xmark',
        warning: 'fa-triangle-exclamation',
        info: 'fa-circle-info',
    };
    var colors = {
        success: 'var(--color-sale)',
        error: 'var(--color-red)',
        warning: 'var(--color-amber)',
        info: 'var(--color-blue)',
    };

    return function (message, type) {
        type = type || 'success';
        var c = getContainer();
        var toast = document.createElement('div');
        toast.style.cssText = 'pointer-events:auto;background:var(--color-paper);border:1px solid var(--color-line);border-radius:0.75rem;box-shadow:0 10px 25px rgba(0,0,0,.12);padding:0.75rem 1rem;display:flex;align-items:flex-start;gap:0.625rem;overflow:hidden;position:relative;min-width:16rem;animation:toastIn .2s ease;';
        toast.innerHTML =
            '<i class="fa-solid ' + (icons[type] || icons.info) + '" style="color:' + (colors[type] || colors.info) + ';margin-top:2px;"></i>' +
            '<div style="flex:1;font-size:0.875rem;color:var(--color-ink);line-height:1.4;">' + String(message).replace(/</g, '&lt;') + '</div>' +
            '<button type="button" aria-label="Close" style="color:var(--color-steel);background:none;border:none;cursor:pointer;font-size:0.875rem;padding:0 0.25rem;">&times;</button>' +
            '<div style="position:absolute;left:0;bottom:0;height:3px;background:' + (colors[type] || colors.info) + ';width:100%;transform-origin:left;animation:toastProgress 3s linear forwards;"></div>';

        var closeBtn = toast.querySelector('button');
        var timer = null;
        function dismiss() {
            if (timer) clearTimeout(timer);
            toast.style.animation = 'toastOut .2s ease forwards';
            setTimeout(function () { toast.remove(); }, 200);
        }
        closeBtn.addEventListener('click', dismiss);
        timer = setTimeout(dismiss, 3000);

        c.appendChild(toast);
        return toast;
    };
})();

// keyframes for toast animations
(function () {
    if (document.getElementById('toast-keyframes')) return;
    var style = document.createElement('style');
    style.id = 'toast-keyframes';
    style.textContent = '@keyframes toastIn{from{opacity:0;transform:translateY(-8px) scale(.98)}to{opacity:1;transform:translateY(0) scale(1)}}@keyframes toastOut{from{opacity:1;transform:translateY(0)}to{opacity:0;transform:translateY(-8px)}}@keyframes toastProgress{from{transform:scaleX(1)}to{transform:scaleX(0)}}';
    document.head.appendChild(style);
})();

const metaContent = (name) =>
    document.querySelector(`meta[name="${name}"]`)?.getAttribute('content') ?? '';

const csrfToken = () =>
    document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

// ---------------------------------------------------------------------------
// Cart + wishlist
// ---------------------------------------------------------------------------

function updateCartCount() {
    const url = metaContent('cart-count-url');
    if (!url) return;

    fetch(url)
        .then(r => r.json())
        .then(data => {
            const count = data.data?.count ?? data.count ?? 0;
            document.querySelectorAll('[data-cart-count]').forEach(el => {
                el.textContent = count;
            });
        })
        .catch(() => {});
}

function addToCart(productId, url) {
    return fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
            'Accept': 'application/json',
        },
        body: JSON.stringify({ product_id: productId, quantity: 1 }),
    })
        .then(r => {
            if (r.status === 419) {
                showToast('Session expired. Please refresh the page and try again.', 'error');
                throw new Error('session expired');
            }
            return r.json();
        })
        .then(data => {
            if (data && data.success) {
                updateCartCount();
                showToast('Added to cart!');
            } else if (data) {
                showToast(data.message || 'Failed to add to cart', 'error');
            }
        })
        .catch(() => {});
}

function addToWishlist(productId, url, loginUrl) {
    return fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
            'Accept': 'application/json',
        },
        body: JSON.stringify({ product_id: productId }),
    })
        .then(r => {
            if (r.status === 401) {
                showToast('Please login to use wishlist', 'error');
                window.location.href = loginUrl;
                throw new Error('unauthenticated');
            }
            return r.json();
        })
        .then(data => {
            showToast(data.message || (data.success ? 'Done' : 'Failed'), data.success ? 'success' : 'error');
        })
        .catch(() => {});
}

function togglePanel(panelId) {
    document.getElementById(panelId)?.classList.toggle('hidden');
}

function updateValueHelper() {
    var helper = this.form?.querySelector('[data-value-helper]');
    if (!helper) return;

    helper.textContent = this.value === 'fixed'
        ? (helper.dataset.fixedText || '')
        : (helper.dataset.pctText || '');
}

function removeWishlistItem(productId, url, el) {
    return fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
            'Accept': 'application/json',
        },
        body: JSON.stringify({ product_id: productId }),
    })
        .then(r => r.json())
        .then(data => {
            el.closest('[data-wishlist-item]')?.remove();
            showToast(data.message || 'Removed from wishlist');
        })
        .catch(() => {});
}

// ---------------------------------------------------------------------------
// Delegated click handling
// ---------------------------------------------------------------------------

document.addEventListener('click', function (event) {
    const target = event.target.closest('[data-action], [data-toggle], [data-add-to-cart], [data-add-to-wishlist]');

    if (!target) return;

    if (target.dataset.toggle) {
        event.preventDefault();
        togglePanel(target.dataset.toggle);
        return;
    }

    const { action, productId } = target.dataset;

    switch (action) {
        case 'add-to-cart':
            event.preventDefault();
            addToCart(productId, target.dataset.url);
            return;

        case 'add-to-wishlist':
            event.preventDefault();
            addToWishlist(productId, target.dataset.url, target.dataset.loginUrl);
            return;

        case 'remove-self':
            event.preventDefault();
            target.closest('[data-removable]')?.remove();
            return;

        case 'remove-wishlist':
            event.preventDefault();
            removeWishlistItem(productId, target.dataset.url, target);
            return;

        case 'move-to-cart':
            event.preventDefault();
            addToCart(productId, target.dataset.cartUrl).then(() => {
                target.closest('[data-wishlist-item]')?.remove();
            });
            return;

        case 'print':
            event.preventDefault();
            window.print();
            return;

        case 'copy-text': {
            event.preventDefault();
            const text = target.dataset.copyText ?? '';
            const original = target.dataset.copyLabel ?? 'Copy Link';

            navigator.clipboard.writeText(text).then(() => {
                target.textContent = 'Copied!';
                setTimeout(() => { target.textContent = original; }, 1500);
            }).catch(() => {
                showToast('Could not copy to clipboard', 'error');
            });
            return;
        }

        case 'select-text':
            event.preventDefault();
            target.select();
            return;

        default:
            break;
    }

    // Generic dispatcher, shared with the `change` listener below.
    dispatchAction(target, event);
});

// Resolve `data-args` and invoke the named global function.
//
//   <button data-action="updateQuantity" data-args="['7', 2]">
//   <button data-action="openVerifyModal" data-args="['7', 'ORD-1']">
//   <input  data-action="updateQuantity" data-args="['7', null]" data-arg-value="1">
//
// Arguments travel as JSON so numbers stay numbers and strings stay strings,
// which bare attribute values would not preserve. `data-arg-value="n"` instead
// takes argument n from the element's own value and coerces it to a number when
// it is numeric, which covers <select>/<input> handlers that used `this.value`.
function dispatchAction(target, event) {
    const { action } = target.dataset;

    if (!action || typeof window[action] !== 'function') return false;

    let args = [];

    if (target.dataset.args) {
        try {
            args = JSON.parse(target.dataset.args);
        } catch {
            return false;
        }
    }

    if (!Array.isArray(args)) return false;

    const valueIndex = target.dataset.argValue;

    if (valueIndex !== undefined) {
        const index = Number(valueIndex);
        const raw = target.value;
        const numeric = Number(raw);

        args[index] = raw !== '' && !Number.isNaN(numeric) ? numeric : raw;
    }

    event.preventDefault();
    window[action].apply(target, args);

    return true;
}

// Auto-submit: <select data-auto-submit> submits its form on change, replacing
// the old onchange="this.form.submit()". Page functions that used to hang off
// onchange="someFn()" run through the shared dispatcher.
document.addEventListener('change', function (event) {
    const el = event.target.closest('[data-auto-submit], [data-goto], [data-action]');

    if (!el) return;

    if (el.hasAttribute('data-auto-submit')) {
        el.form?.submit();
        return;
    }

    if (el.hasAttribute('data-goto')) {
        if (el.value) {
            window.location.href = el.value;
        }
        return;
    }

    dispatchAction(el, event);
});

// ---------------------------------------------------------------------------
// Confirm-on-submit (replaces inline onsubmit="return confirm(...)")
// ---------------------------------------------------------------------------

document.addEventListener('submit', function (event) {
    const form = event.target.closest('[data-confirm]');

    if (!form) return;

    if (!window.confirm(form.dataset.confirm)) {
        event.preventDefault();
    }
});

// ---------------------------------------------------------------------------
// Alpine components
//
// Loaded from @alpinejs/csp, which parses expressions with an interpreter
// rather than new Function(). That build rejects arrow functions, property
// assignment and template literals inside attributes, so any non-trivial logic
// lives here as a registered component instead.
// ---------------------------------------------------------------------------

document.addEventListener('alpine:init', function () {
    window.Alpine.data('popup', function () {
        return {
            open: false,

            get cookieKey() { return this.$el.dataset.cookieKey ?? ''; },
            get popupId() { return this.$el.dataset.popupId ?? ''; },
            get delay() { return parseInt(this.$el.dataset.delay ?? '0', 10); },
            get enableCookie() { return this.$el.dataset.enableCookie === '1'; },
            get showOnlyOnce() { return this.$el.dataset.showOnlyOnce === '1'; },

            init() {
                if (this.wasAlreadyShown()) {
                    this.open = false;
                    return;
                }

                this.timer = setTimeout(() => { this.open = true; }, this.delay);
            },

            wasAlreadyShown() {
                if (this.cookieKey && document.cookie.split(';').some(c => c.trim().startsWith(this.cookieKey + '='))) {
                    return true;
                }

                return this.showOnlyOnce && sessionStorage.getItem('popup_' + this.popupId) !== null;
            },

            setCookie() {
                if (!this.enableCookie || !this.cookieKey) return;
                document.cookie = this.cookieKey + '=1;max-age=' + (this.cookieDays * 24 * 60 * 60) + ';path=/';
            },

            get cookieDays() {
                return parseInt(this.$el.dataset.cookieDays ?? '7', 10);
            },

            setSession() {
                if (!this.showOnlyOnce || !this.popupId) return;
                sessionStorage.setItem('popup_' + this.popupId, '1');
            },

            dismiss() {
                clearTimeout(this.timer);
                this.setCookie();
                this.setSession();
                this.open = false;
            },

            close() {
                this.dismiss();
            },
        };
    });
});

// ---------------------------------------------------------------------------
// Boot
// ---------------------------------------------------------------------------

document.addEventListener('DOMContentLoaded', function () {
    updateCartCount();

    // Auto-hide flash messages
    document.querySelectorAll('.flash-message').forEach(el => {
        setTimeout(() => el.remove(), 5000);
    });
});

// ---------------------------------------------------------------------------
// Settings page — sticky section navigation
// ---------------------------------------------------------------------------

function setupSettingsNav() {
    const links = document.querySelectorAll('.nav-link');
    const sections = Array.from(links)
        .map((link) => document.querySelector(link.getAttribute('href')))
        .filter(Boolean);

    if (!sections.length) {
        return;
    }

    const activate = (id) => {
        links.forEach((l) => l.classList.toggle('active', l.getAttribute('href') === '#' + id));
    };

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    activate(entry.target.id);
                }
            });
        },
        { rootMargin: '-40% 0px -55% 0px', threshold: 0 }
    );

    sections.forEach((section) => observer.observe(section));

    links.forEach((link) => {
        link.addEventListener('click', (event) => {
            const id = link.getAttribute('href').slice(1);
            const target = document.getElementById(id);
            if (target) {
                event.preventDefault();
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });
}

if (document.querySelector('.nav-link')) {
    setupSettingsNav();
}

/**
 * Theme color picker sync: each colour input sits transparently on top of its
 * hex label, so the label and the preview swatch must mirror the picker on
 * change. The markup is rendered by admin/setting/index.blade.php as
 * <div class="relative flex-1"><input type="color" name="color_x">…
 * <span class="color-hex">#rrggbb</span></div> followed by the swatch div.
 */
function setupColorPickers() {
    const pickers = document.querySelectorAll('input[type="color"][name^="color_"]');

    pickers.forEach((picker) => {
        const wrap = picker.parentElement;
        const label = wrap?.querySelector('.color-hex');
        const swatch = wrap?.nextElementSibling?.firstElementChild;

        const sync = () => {
            if (label) label.textContent = picker.value.toUpperCase();
            if (swatch) swatch.style.backgroundColor = picker.value;
        };

        picker.addEventListener('input', sync);
        picker.addEventListener('change', sync);
    });
}

if (document.querySelector('input[name="color_ink"]')) {
    setupColorPickers();
}

/**
 * Reusable Media Center picker.
 *
 * Markup is emitted by resources/views/components/admin/media-picker.blade.php:
 * a hidden input carrying the chosen media path plus a button. Clicking the
 * button fetches the library from the picker endpoint and shows a modal grid;
 * choosing an item writes its path into the hidden input and, when a target
 * preview element is configured, swaps its image.
 */
function setupMediaPickers() {
    const pickers = document.querySelectorAll('[data-media-picker]:not([data-picker-ready])');
    if (!pickers.length) return;

    pickers.forEach((picker) => {
        picker.dataset.pickerReady = '1';
        const button = picker.querySelector('.media-picker-open');
        const isMultiple = picker.dataset.mediaPickerMultiple === '1';
        const hidden = picker.querySelector('input[type="hidden"]');
        if (!button || (!hidden && !isMultiple)) return;

        const url = picker.dataset.mediaPickerUrl;
        const name = picker.dataset.mediaPickerName;
        const targetId = picker.dataset.mediaPickerTarget;
        const accept = picker.dataset.mediaPickerAccept || 'image';
        const list = picker.querySelector('.media-picker-list');

        // In multiple mode each selection is appended as its own hidden input
        // (under the same array name) plus a removable thumbnail chip, so one
        // form can carry several library images.
        const appendMedia = (item) => {
            // Never add the same asset twice: one `images_path[]` field used to
            // be driven by two pickers, so the same file could be appended
            // repeatedly and the carousel rendered duplicate slides.
            const already = Array.from(picker.querySelectorAll('input[type="hidden"][name="' + name + '"]'))
                .some((el) => el.value === item.path);
            if (already) {
                if (typeof showToast === 'function') showToast('That image is already in the list.', 'warning');
                return;
            }

            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = item.path;
            picker.appendChild(input);

            if (!list) return;

            const chip = document.createElement('div');
            chip.className = 'relative w-16 h-16 rounded border hairline overflow-hidden';
            chip.innerHTML =
                '<img src="' + item.url + '" alt="" class="w-full h-full object-cover">' +
                '<button type="button" class="absolute top-0 right-0 bg-[var(--color-red)] text-white text-xs leading-none w-5 h-5 flex items-center justify-center" aria-label="Remove">&times;</button>';
            chip.querySelector('button').addEventListener('click', () => {
                input.remove();
                chip.remove();
            });
            list.appendChild(chip);
        };

        // The picker endpoint already returns a fully resolved URL. Building
        // '/storage/' + path here produced broken/empty src when a row carried
        // a leading slash, a `storage/` prefix or a remote URL.
        const setPreview = (src) => {
            if (!targetId || !src) return;
            const preview = document.getElementById(targetId);
            if (!preview) return;
            preview.classList.remove('hidden');
            if (preview.tagName === 'IMG') {
                preview.src = src;
            } else {
                const img = document.createElement('img');
                img.src = src;
                img.className = preview.className;
                img.id = preview.id;
                img.alt = '';
                preview.replaceWith(img);
            }
        };

        const openModal = () => {
            const modal = document.createElement('div');
            modal.className = 'fixed inset-0 z-50 flex items-center justify-center bg-[var(--color-ink)]/70 p-4';
            modal.innerHTML =
                '<div class="bg-[var(--color-paper)] rounded-lg w-full max-w-4xl max-h-[85vh] flex flex-col overflow-hidden">' +
                '<div class="flex items-center justify-between gap-3 p-4 border-b hairline">' +
                '<h3 class="font-semibold text-[var(--color-ink)] flex items-center gap-2"><i class="fa-solid fa-photo-film text-[var(--color-red)]"></i> Media Library</h3>' +
                '<button type="button" class="media-close p-2 rounded-full hover:bg-[var(--color-paper-dim)]" aria-label="Close"><i class="fa-solid fa-xmark text-xl"></i></button>' +
                '</div>' +
                '<div class="p-4 border-b hairline"><input type="search" class="media-search w-full border hairline rounded-lg px-4 py-2.5" placeholder="Search media…"></div>' +
                '<div class="media-grid p-4 overflow-y-auto grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3"></div>' +
                '</div>';
            document.body.appendChild(modal);

            const grid = modal.querySelector('.media-grid');
            const search = modal.querySelector('.media-search');
            const close = () => modal.remove();

            modal.querySelector('.media-close').addEventListener('click', close);
            modal.addEventListener('click', (event) => {
                if (event.target === modal) close();
            });

            const render = (items) => {
                grid.innerHTML = '';
                if (!items.length) {
                    grid.innerHTML = '<p class="col-span-full text-center text-sm text-[var(--color-steel)] py-8">No media found.</p>';
                    return;
                }
                items.forEach((item) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'group border hairline rounded-lg overflow-hidden text-left hover:border-[var(--color-red)] transition';
                    btn.innerHTML =
                        '<div class="aspect-square bg-[var(--color-paper-dim)] flex items-center justify-center overflow-hidden"><img src="' + item.url + '" alt="" loading="lazy" class="w-full h-full object-cover"></div>' +
                        '<p class="px-2 py-1.5 text-xs text-[var(--color-steel)] truncate">' + String(item.name).replace(/</g, '&lt;') + '</p>';
                    btn.addEventListener('click', () => {
                        if (isMultiple) {
                            appendMedia(item);
                        } else {
                            hidden.value = item.path;
                            setPreview(item.url);
                        }
                        close();
                        if (typeof showToast === 'function') showToast('Media selected.', 'success');
                    });
                    grid.appendChild(btn);
                });
            };

            let timer = null;
            const load = (query) => {
                grid.innerHTML = '<p class="col-span-full text-center text-sm text-[var(--color-steel)] py-8">Loading…</p>';
                const params = new URLSearchParams({ accept: accept });
                if (query) params.set('search', query);
                fetch(url + '?' + params.toString(), { headers: { Accept: 'application/json' } })
                    .then((response) => response.json())
                    .then((payload) => render(payload.data || []))
                    .catch(() => {
                        grid.innerHTML = '<p class="col-span-full text-center text-sm text-[var(--color-red)] py-8">Could not load media.</p>';
                    });
            };

            search.addEventListener('input', function () {
                const query = this.value.trim();
                clearTimeout(timer);
                timer = setTimeout(() => load(query), 250);
            });

            load('');
        };

        button.addEventListener('click', openModal);
    });
}

if (document.querySelector('[data-media-picker]')) {
    setupMediaPickers();
}

// Expose globally so inline view scripts (e.g. banner form dynamic rows) can
// (re)initialize pickers for elements added after the initial page load.
window.setupMediaPickers = setupMediaPickers;

// ---------------------------------------------------------------------------
// Analytics real-time refresh
// ---------------------------------------------------------------------------
//
// The real-time tab used a <meta http-equiv="refresh"> to poll every 30s. That
// tag was emitted inside @section('header'), which layouts.admin yields inside
// <main>, and browsers only honour a refresh meta in <head> — so the page never
// actually reloaded. An explicit button is predictable, and the query string is
// preserved so the selected period survives the reload.

function reloadAnalyticsPage() {
    window.location.reload();
}

// Admin sidebar scroll restore
(function () {
    var sidebar = document.getElementById('admin-sidebar');
    if (!sidebar) return;
    var key = 'adminSidebarScroll';
    var saved = sessionStorage.getItem(key);
    if (saved !== null) {
        sidebar.scrollTop = parseInt(saved, 10) || 0;
        sessionStorage.removeItem(key);
    }
    sidebar.addEventListener('scroll', function () {
        sessionStorage.setItem(key, sidebar.scrollTop);
    });
    sidebar.querySelectorAll('a').forEach(function (link) {
        link.addEventListener('click', function () {
            sessionStorage.setItem(key, sidebar.scrollTop);
        });
    });
})();

window.updateCartCount = updateCartCount;
window.updateValueHelper = updateValueHelper;




document.addEventListener('DOMContentLoaded', function () {
    var wrap = document.getElementById('admin-search-wrap');
    var input = document.getElementById('admin-search-input');
    var dropdown = document.getElementById('admin-search-dropdown');
    var card = dropdown ? dropdown.parentElement : null;
    var results = document.getElementById('admin-search-results');
    if (!wrap || !input || !dropdown || !results) return;

    function levenshtein(a, b) {
        if (a === b) return 0;
        if (!a.length) return b.length;
        if (!b.length) return a.length;
        var prev = [];
        for (var j = 0; j <= b.length; j++) prev[j] = j;
        for (var i = 1; i <= a.length; i++) {
            var cur = [i];
            for (var j = 1; j <= b.length; j++) {
                var cost = a.charAt(i - 1) === b.charAt(j - 1) ? 0 : 1;
                cur[j] = Math.min(prev[j] + 1, cur[j - 1] + 1, prev[j - 1] + cost);
            }
            prev = cur;
        }
        return prev[b.length];
    }
    function score(item, q) {
        var label = item.label.toLowerCase();
        var group = (item.group || '').toLowerCase();
        if (!q) return 0;
        var idx = label.indexOf(q);
        if (idx !== -1) return idx;
        var words = label.split(/[^a-z0-9]+/);
        var best = levenshtein(q, label);
        words.forEach(function (w) { if (w) best = Math.min(best, levenshtein(q, w)); });
        best = Math.min(best, levenshtein(q, group));
        return 100 + best;
    }
    function render(q) {
        results.innerHTML = '';
        var items = window.adminSearchItems || [];
        var ql = (q || '').toLowerCase();
        var threshold = ql.length <= 4 ? 2 : 3;
        var filtered = items.map(function (item) { return { item: item, s: score(item, ql) }; })
            .filter(function (x) { if (!ql) return true; if (x.s < 100) return true; return (x.s - 100) <= threshold; })
            .sort(function (a, b) { return a.s - b.s; }).map(function (x) { return x.item; });
        var groups = {};
        filtered.forEach(function (item) {
            var g = item.group || 'Other';
            if (!groups[g]) groups[g] = [];
            groups[g].push(item);
        });
        Object.keys(groups).sort().forEach(function (g) {
            var header = document.createElement('li');
            header.className = 'px-4 pt-3 pb-1 text-xs font-semibold uppercase tracking-wider text-[var(--color-steel)]';
            header.textContent = g;
            results.appendChild(header);
            groups[g].forEach(function (item) {
                var li = document.createElement('li');
                var a = document.createElement('a');
                a.href = item.url;
                a.className = 'flex items-center gap-2 px-4 py-2 text-sm text-[var(--color-ink)] hover:bg-[var(--color-paper-dim)]';
                var span = document.createElement('span');
                var label = item.label;
                if (ql) {
                    var idx = label.toLowerCase().indexOf(ql);
                    if (idx !== -1) {
                        span.appendChild(document.createTextNode(label.slice(0, idx)));
                        var b = document.createElement('strong');
                        b.className = 'text-[var(--color-red)] font-semibold';
                        b.textContent = label.slice(idx, idx + ql.length);
                        span.appendChild(b);
                        span.appendChild(document.createTextNode(label.slice(idx + ql.length)));
                    } else {
                        span.textContent = label;
                    }
                } else {
                    span.textContent = label;
                }
                a.appendChild(span);
                li.appendChild(a);
                results.appendChild(li);
            });
        });
        var countEl = document.getElementById('admin-search-count');
        if (countEl) countEl.textContent = filtered.length ? (filtered.length + ' result' + (filtered.length === 1 ? '' : 's')) : '';
        if (!filtered.length) {
            var li = document.createElement('li');
            li.className = 'px-4 py-6 text-sm text-[var(--color-steel)] text-center';
            li.innerHTML = '<i class="fa-solid fa-magnifying-glass mb-2 block text-2xl opacity-30"></i>No matching pages';
            results.appendChild(li);
        }
        // initial highlight
        var links = results.querySelectorAll('a');
        links.forEach(function (a, i) {
            if (i === activeIndex) a.classList.add('bg-[var(--color-paper-dim)]');
        });
    }
    var activeIndex = 0;
    function open() {
        dropdown.classList.remove('hidden');
        card.classList.remove('rounded-xl');
        card.classList.add('rounded-t-xl', 'border-b-0');
        activeIndex = 0;
        render(input.value);
    }
    function close() {
        dropdown.classList.add('hidden');
        card.classList.add('rounded-xl');
        card.classList.remove('rounded-t-xl', 'border-b-0');
    }
    function updateActive() {
        var links = results.querySelectorAll('a');
        links.forEach(function (a, i) {
            if (i === activeIndex) a.classList.add('bg-[var(--color-paper-dim)]');
            else a.classList.remove('bg-[var(--color-paper-dim)]');
        });
    }
    input.addEventListener('focus', open);
    input.addEventListener('input', function () { open(); activeIndex = 0; render(input.value); });
    input.addEventListener('keydown', function (e) {
        var links = results.querySelectorAll('a');
        if (e.key === 'Escape') { close(); input.blur(); return; }
        if (e.key === 'ArrowDown') { e.preventDefault(); if (links.length) { activeIndex = (activeIndex + 1) % links.length; updateActive(); } return; }
        if (e.key === 'ArrowUp') { e.preventDefault(); if (links.length) { activeIndex = (activeIndex - 1 + links.length) % links.length; updateActive(); } return; }
        if (e.key === 'Enter') {
            e.preventDefault();
            if (links[activeIndex]) window.location.href = links[activeIndex].getAttribute('href');
        }
    });
    document.addEventListener('click', function (e) {
        if (!wrap.contains(e.target)) close();
    });
    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && (e.key === 'k' || e.key === 'K')) {
            e.preventDefault();
            input.focus();
        }
    });
    render('');
});

// ---------------------------------------------------------------------------
// Storefront banner carousels (hero, promotional, sale, footer)
// ---------------------------------------------------------------------------
(function () {
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    document.querySelectorAll('[data-banner-carousel], [data-hero-carousel]').forEach(function (root) {
        var track = root.querySelector('[data-carousel-track]');
        if (!track) return;

        var slides = Array.from(track.children);
        if (slides.length <= 1) return;

        var prevBtn = root.querySelector('[data-carousel-prev]');
        var nextBtn = root.querySelector('[data-carousel-next]');
        var dotsContainer = root.querySelector('[data-carousel-dots]');
        var autoplayDelay = parseInt(root.getAttribute('data-autoplay'), 10) || 5000;
        var index = 0;
        var interval = null;

        function syncVideos() {
            slides.forEach(function (slide, i) {
                slide.querySelectorAll('video').forEach(function (video) {
                    if (i !== index) {
                        video.pause();
                        return;
                    }

                    if (!reduceMotion && video.autoplay) {
                        var promise = video.play();
                        if (promise && typeof promise.catch === 'function') promise.catch(function () {});
                    }
                });
            });
        }

        function updateDots() {
            if (!dotsContainer) return;
            dotsContainer.querySelectorAll('[data-carousel-dot]').forEach(function (dot, i) {
                dot.classList.toggle('is-active', i === index);
                dot.setAttribute('aria-current', i === index ? 'true' : 'false');
            });
        }

        function goTo(i) {
            index = (i + slides.length) % slides.length;
            track.style.transform = 'translateX(-' + (index * 100) + '%)';
            slides.forEach(function (slide, slideIndex) {
                slide.setAttribute('aria-hidden', slideIndex === index ? 'false' : 'true');
            });
            updateDots();
            syncVideos();
        }

        function start() {
            if (reduceMotion || interval) return;
            interval = setInterval(function () { goTo(index + 1); }, autoplayDelay);
        }

        function stop() {
            if (!interval) return;
            clearInterval(interval);
            interval = null;
        }

        function restart() {
            stop();
            start();
        }

        if (prevBtn) prevBtn.addEventListener('click', function () { restart(); goTo(index - 1); });
        if (nextBtn) nextBtn.addEventListener('click', function () { restart(); goTo(index + 1); });

        if (dotsContainer) {
            dotsContainer.querySelectorAll('[data-carousel-dot]').forEach(function (dot, i) {
                dot.addEventListener('click', function () { restart(); goTo(i); });
            });
        }

        var touchStartX = null;
        var touchStartY = null;

        root.addEventListener('touchstart', function (event) {
            if (event.touches.length !== 1) return;
            touchStartX = event.touches[0].clientX;
            touchStartY = event.touches[0].clientY;
            stop();
        }, { passive: true });

        root.addEventListener('touchend', function (event) {
            if (touchStartX === null || !event.changedTouches.length) return;
            var deltaX = event.changedTouches[0].clientX - touchStartX;
            var deltaY = event.changedTouches[0].clientY - touchStartY;
            touchStartX = null;
            touchStartY = null;

            if (Math.abs(deltaX) > 40 && Math.abs(deltaX) > Math.abs(deltaY)) {
                restart();
                goTo(index + (deltaX < 0 ? 1 : -1));
            } else {
                start();
            }
        }, { passive: true });

        root.addEventListener('mouseenter', stop);
        root.addEventListener('mouseleave', start);
        root.addEventListener('focusin', stop);
        root.addEventListener('focusout', function (event) {
            if (!root.contains(event.relatedTarget)) start();
        });

        goTo(0);
        start();
    });
})();
