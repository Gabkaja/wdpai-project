import { api } from '../api.js';
import { t } from '../i18n.js';

const rows = document.querySelector('[data-log-rows]');
const template = document.querySelector('template[data-template="admin-log-row"]');
const status = document.querySelector('[data-log-status]');
const announcer = document.querySelector('[data-log-announcer]');
const seen = new Set();
let loading = false;

if (rows) {
    for (const row of rows.querySelectorAll('[data-log-id]')) {
        if (row.dataset.logId) {
            seen.add(row.dataset.logId);
        }
    }
}

function announce(text) {
    if (!announcer) {
        return;
    }

    announcer.textContent = '';
    window.setTimeout(() => {
        announcer.textContent = text;
    }, 50);
}

function setStatus(text, isError = false) {
    if (!status) {
        return;
    }

    status.textContent = text;
    status.classList.toggle('admin-logs-status--error', isError);
    status.hidden = text === '';
}

function buildRow(item) {
    if (!template) {
        return null;
    }

    const row = template.content.firstElementChild.cloneNode(true);
    row.dataset.logId = String(item.id);

    const time = row.querySelector('[data-log-time]');

    if (time) {
        time.dateTime = item.created_at;
        time.textContent = item.created_at_display;
        time.title = item.created_at_title;
    }

    const level = row.querySelector('[data-log-level]');

    if (level) {
        const value = ['info', 'warning', 'error'].includes(item.level) ? item.level : 'info';
        level.textContent = item.level;
        level.classList.add(`log-badge--${value}`);
    }

    const user = row.querySelector('[data-log-user]');

    if (user) {
        user.replaceChildren();

        if (item.user_id !== null && item.user_id !== undefined && item.username) {
            const link = document.createElement('a');
            link.className = 'admin-table__name admin-table__name--link';
            link.href = `/admin/logs?user_id=${encodeURIComponent(item.user_id)}`;
            link.textContent = item.username;
            user.appendChild(link);
        } else {
            user.textContent = '-';
        }
    }

    const message = row.querySelector('[data-log-message]');

    if (message) {
        message.textContent = item.message;
    }

    return row;
}

function appendRows(items) {
    if (!rows || !Array.isArray(items)) {
        return 0;
    }

    const fragment = document.createDocumentFragment();
    let added = 0;

    for (const item of items) {
        const id = String(item.id);

        if (seen.has(id)) {
            continue;
        }

        const row = buildRow(item);

        if (!row) {
            continue;
        }

        seen.add(id);
        fragment.appendChild(row);
        added++;
    }

    rows.appendChild(fragment);

    return added;
}

async function loadMore(link) {
    if (loading) {
        return;
    }

    const url = new URL(link.href, window.location.href);
    loading = true;
    link.setAttribute('aria-busy', 'true');
    setStatus('');

    try {
        const data = await api.get(url.pathname + url.search);
        appendRows(data.items);

        if (data.has_more && data.next_page !== null) {
            url.searchParams.set('page', String(data.next_page));
            link.href = url.pathname + url.search;
        } else {
            link.remove();
        }

        announce(t('js.search.updated'));
    } catch (error) {
        setStatus(t('js.search.error'), true);
        announce(t('js.search.error'));
    } finally {
        loading = false;

        if (link.isConnected) {
            link.removeAttribute('aria-busy');
        }
    }
}

document.addEventListener('click', (event) => {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return;
    }

    if (!(event.target instanceof Element)) {
        return;
    }

    const link = event.target.closest('[data-log-load-more]');

    if (!link) {
        return;
    }

    event.preventDefault();
    event.stopPropagation();
    loadMore(link);
}, true);
