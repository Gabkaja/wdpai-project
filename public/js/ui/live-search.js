import { t } from '../i18n.js';

const DEBOUNCE = 250;
const TIMEOUT = 10000;
const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

const forms = Array.from(document.querySelectorAll('form[data-live-search]'));
const regions = Array.from(document.querySelectorAll('[data-live-search-results]'));

if (regions.length > 0) {
    init();
}

function init() {
    let timer = null;
    let controller = null;
    let retry = null;
    let announceTimer = null;
    const error = createError();

    const setBusy = (busy) => {
        for (const node of [...forms, ...Array.from(document.querySelectorAll('[data-live-search-results]'))]) {
            if (busy) {
                node.setAttribute('aria-busy', 'true');
            } else {
                node.removeAttribute('aria-busy');
            }
        }
    };

    const announce = (text) => {
        const live = document.querySelector('[data-live-search-announcer]');

        if (!live) {
            return;
        }

        clearTimeout(announceTimer);
        live.textContent = '';
        announceTimer = setTimeout(() => {
            live.textContent = text;
        }, 50);
    };

    const showError = () => {
        if (!error) {
            return;
        }

        error.message.textContent = t('js.search.error');
        error.el.hidden = false;
    };

    const hideError = () => {
        if (error) {
            error.el.hidden = true;
        }
    };

    const navigate = async (url, mode = 'none', force = false) => {
        const target = url.pathname + url.search;
        const current = window.location.pathname + window.location.search;

        if (!force && target === current) {
            return;
        }

        if (controller) {
            controller.abort();
        }

        controller = new AbortController();
        const active = controller;
        const timeout = setTimeout(() => active.abort(), TIMEOUT);
        const focus = captureFocus();

        hideError();
        setBusy(true);

        try {
            const response = await fetch(target, {
                credentials: 'same-origin',
                headers: { Accept: 'text/html' },
                signal: active.signal,
            });

            if (!response.ok) {
                throw new Error('request_failed');
            }

            const html = await response.text();

            if (active !== controller) {
                return;
            }

            const parsed = new DOMParser().parseFromString(html, 'text/html');
            const updated = swapRegions(parsed);

            if (updated === 0) {
                window.location.assign(target);
                return;
            }

            syncForms(parsed);

            if (mode === 'push') {
                window.history.pushState({ liveSearch: true }, '', target);
            } else if (mode === 'replace') {
                window.history.replaceState({ liveSearch: true }, '', target);
            }

            retry = null;
            restoreFocus(focus);
            announce(t('js.search.updated'));
        } catch (caught) {
            if (active !== controller) {
                return;
            }

            retry = url;
            showError();
            announce(t('js.search.error'));
        } finally {
            clearTimeout(timeout);

            if (active === controller) {
                setBusy(false);
            }
        }
    };

    const runForm = (form, mode) => {
        clearTimeout(timer);
        navigate(formUrl(form), mode);
    };

    for (const form of forms) {
        const searchInput = form.querySelector('input[type="search"][name="q"]');

        if (searchInput) {
            searchInput.addEventListener('input', () => {
                clearTimeout(timer);
                timer = setTimeout(() => navigate(formUrl(form), 'replace'), DEBOUNCE);
            });
        }

        form.addEventListener('change', (event) => {
            if (!(event.target instanceof Element)) {
                return;
            }

            if (event.target.matches('select, input[type="checkbox"], input[type="radio"]')) {
                runForm(form, 'push');
            }
        });

        form.addEventListener('submit', (event) => {
            event.preventDefault();
            runForm(form, 'push');
        });
    }

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        if (!(event.target instanceof Element)) {
            return;
        }

        const link = event.target.closest('a[href]');

        if (!link || !link.closest('[data-live-search-results]')) {
            return;
        }

        if ((link.target && link.target !== '_self') || link.hasAttribute('download')) {
            return;
        }

        const url = new URL(link.href, window.location.href);

        if (url.origin !== window.location.origin || url.pathname !== window.location.pathname) {
            return;
        }

        event.preventDefault();
        navigate(url, 'push');
    });

    window.addEventListener('popstate', () => {
        navigate(new URL(window.location.href), 'none', true);
    });

    if (error) {
        error.button.addEventListener('click', () => {
            if (!retry) {
                return;
            }

            const target = retry.pathname + retry.search;
            const current = window.location.pathname + window.location.search;
            navigate(retry, target === current ? 'replace' : 'push', true);
        });
    }
}

function formUrl(form) {
    const url = new URL(form.getAttribute('action') || window.location.pathname, window.location.href);
    const params = new URLSearchParams();

    for (const [name, raw] of new FormData(form).entries()) {
        if (typeof raw !== 'string') {
            continue;
        }

        const value = name === 'q' ? raw.trim() : raw;

        if (value !== '') {
            params.set(name, value);
        }
    }

    url.search = params.toString();
    url.hash = '';

    return url;
}

function swapRegions(source) {
    const keys = new Set();
    let updated = 0;

    for (const node of document.querySelectorAll('[data-live-search-results]')) {
        keys.add(node.getAttribute('data-live-search-results'));
    }

    for (const key of keys) {
        if (!key) {
            continue;
        }

        const selector = `[data-live-search-results="${key}"]`;
        const current = document.querySelector(selector);
        const next = source.querySelector(selector);

        if (current && next) {
            current.replaceChildren(...next.childNodes);
            updated++;
        }
    }

    const currentCounts = document.querySelectorAll('[data-live-search-count]');
    const nextCounts = source.querySelectorAll('[data-live-search-count]');

    currentCounts.forEach((node, index) => {
        const next = nextCounts[index];

        if (next) {
            node.textContent = next.textContent;
            updated++;
        }
    });

    return updated;
}

function syncForms(source) {
    const nextForms = Array.from(source.querySelectorAll('form[data-live-search]'));

    forms.forEach((form, index) => {
        if (nextForms[index]) {
            syncForm(form, nextForms[index]);
        }
    });
}

function syncForm(form, source) {
    for (const hidden of form.querySelectorAll('input[type="hidden"]')) {
        hidden.remove();
    }

    for (const hidden of source.querySelectorAll('input[type="hidden"]')) {
        form.appendChild(hidden.cloneNode(true));
    }

    for (const field of source.querySelectorAll('input[name], select[name], textarea[name]')) {
        const type = String(field.type || '').toLowerCase();

        if (type === 'hidden') {
            continue;
        }

        const current = findControl(form, field);

        if (!current) {
            continue;
        }

        if (type === 'checkbox' || type === 'radio') {
            current.checked = field.checked;
        } else if (field.tagName === 'SELECT') {
            current.value = field.value;
        } else if (document.activeElement !== current) {
            current.value = field.value;
        }
    }
}

function findControl(form, field) {
    const type = String(field.type || '').toLowerCase();

    for (const current of form.querySelectorAll('input[name], select[name], textarea[name]')) {
        if (current.name !== field.name) {
            continue;
        }

        const currentType = String(current.type || '').toLowerCase();

        if (type === 'checkbox' || type === 'radio') {
            if (currentType === type && current.value === field.value) {
                return current;
            }

            continue;
        }

        if (current.tagName === field.tagName && currentType === type) {
            return current;
        }
    }

    return null;
}

function captureFocus() {
    const active = document.activeElement;

    if (!active || active === document.body || active === document.documentElement) {
        return null;
    }

    const region = active.closest('[data-live-search-results]');

    if (!region) {
        return null;
    }

    const nodes = Array.from(region.querySelectorAll(FOCUSABLE));

    return {
        key: region.getAttribute('data-live-search-results'),
        index: nodes.indexOf(active),
    };
}

function restoreFocus(descriptor) {
    if (!descriptor || descriptor.index < 0) {
        return;
    }

    const region = Array.from(document.querySelectorAll('[data-live-search-results]'))
        .find((node) => node.getAttribute('data-live-search-results') === descriptor.key);

    if (!region) {
        return;
    }

    const nodes = Array.from(region.querySelectorAll(FOCUSABLE));
    const target = nodes[descriptor.index];

    if (target) {
        target.focus({ preventScroll: true });

        return;
    }

    region.setAttribute('tabindex', '-1');
    region.focus({ preventScroll: true });
    region.removeAttribute('tabindex');
}

function createError() {
    const region = regions[regions.length - 1];

    if (!region || !region.parentNode) {
        return null;
    }

    const el = document.createElement('div');
    el.className = 'live-search__error';
    el.hidden = true;
    el.setAttribute('role', 'alert');

    const message = document.createElement('p');
    message.className = 'live-search__error-message';

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'button button--secondary live-search__retry';
    button.textContent = t('js.common.retry');

    el.append(message, button);
    region.after(el);

    return { el, message, button };
}
