const DEBOUNCE = 250;
const TIMEOUT = 10000;

function searchUrl(form) {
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

    return url;
}

function swapRegions(source) {
    const keys = new Set();
    let updated = 0;

    document.querySelectorAll('[data-live-search-results]').forEach((node) => {
        keys.add(node.getAttribute('data-live-search-results'));
    });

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

for (const form of document.querySelectorAll('form[data-live-search]')) {
    const input = form.querySelector('input[type="search"][name="q"]');

    if (!input) {
        continue;
    }

    let timer = null;
    let controller = null;
    let lastUrl = '';

    const run = async () => {
        const url = searchUrl(form);
        const target = url.pathname + url.search;

        if (target === lastUrl) {
            return;
        }

        if (controller) {
            controller.abort();
        }

        controller = new AbortController();
        const active = controller;
        const timeout = setTimeout(() => active.abort(), TIMEOUT);

        form.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(target, {
                credentials: 'same-origin',
                headers: { Accept: 'text/html' },
                signal: active.signal,
            });

            if (!response.ok || active !== controller) {
                return;
            }

            const html = await response.text();

            if (active !== controller) {
                return;
            }

            const parsed = new DOMParser().parseFromString(html, 'text/html');

            if (swapRegions(parsed) === 0) {
                return;
            }

            lastUrl = target;
            window.history.replaceState(null, '', target);
        } catch (error) {
            if (active !== controller) {
                return;
            }
        } finally {
            clearTimeout(timeout);

            if (active === controller) {
                form.removeAttribute('aria-busy');
            }
        }
    };

    input.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(run, DEBOUNCE);
    });

    form.addEventListener('submit', () => {
        clearTimeout(timer);

        if (controller) {
            controller.abort();
        }
    });
}
