import { api } from '../api.js';
import { t, tn } from '../i18n.js';

const entryTemplate = document.querySelector('template[data-template="admin-log-entry"]');
const groupTemplate = document.querySelector('template[data-template="admin-log-group"]');
const status = document.querySelector('[data-log-status]');
const announcer = document.querySelector('[data-log-announcer]');
const focused = new WeakSet();
let loading = false;
let focusScheduled = false;

const LEVELS = ['info', 'warning', 'error'];

function currentList() {
    return document.querySelector('[data-log-results-list]');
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

function appendHighlighted(parent, text, query) {
    if (!parent) {
        return;
    }

    if (!query) {
        parent.textContent = text;

        return;
    }

    const haystack = text.toLowerCase();
    const needle = query.toLowerCase();

    if (needle === '') {
        parent.textContent = text;

        return;
    }

    let offset = 0;
    let found = haystack.indexOf(needle, offset);

    while (found !== -1) {
        if (found > offset) {
            parent.appendChild(document.createTextNode(text.slice(offset, found)));
        }

        const mark = document.createElement('mark');
        mark.textContent = text.slice(found, found + needle.length);
        parent.appendChild(mark);
        offset = found + needle.length;
        found = haystack.indexOf(needle, offset);
    }

    if (offset < text.length) {
        parent.appendChild(document.createTextNode(text.slice(offset)));
    }
}

function buildLogLink(item, page) {
    const url = new URL(window.location.href);
    const params = new URLSearchParams(window.location.search);
    params.delete('log');

    if (page > 1) {
        params.set('page', String(page));
    } else {
        params.delete('page');
    }

    params.set('log', String(item.id));

    return `${url.pathname}?${params.toString()}#log-${item.id}`;
}

function buildEntry(item, query, page) {
    if (!entryTemplate) {
        return null;
    }

    const node = entryTemplate.content.firstElementChild.cloneNode(true);
    const level = LEVELS.includes(item.level) ? item.level : 'info';

    node.id = `log-${item.id}`;
    node.dataset.logId = String(item.id);
    node.dataset.logDate = item.day;
    node.classList.add(`admin-log--${level}`);

    const time = node.querySelector('[data-log-time]');

    if (time) {
        time.dateTime = item.created_at;
        time.textContent = item.time_label;
        time.title = item.created_at_title;
    }

    const levelNode = node.querySelector('[data-log-level]');

    if (levelNode) {
        levelNode.textContent = item.level;
        levelNode.classList.add(`log-badge--${level}`);
    }

    const user = node.querySelector('[data-log-user]');

    if (user) {
        user.replaceChildren();

        if (item.user_id !== null && item.user_id !== undefined && item.username) {
            const link = document.createElement('a');
            link.className = 'admin-log__user-link';
            link.href = `/admin/logs?user_id=${encodeURIComponent(item.user_id)}`;
            link.setAttribute('aria-label', t('admin.logs.user_link', { username: item.username }));
            link.textContent = item.username;
            user.appendChild(link);
        } else {
            user.textContent = '-';
        }
    }

    appendHighlighted(node.querySelector('[data-log-preview]'), item.message, query);
    appendHighlighted(node.querySelector('[data-log-full]'), item.message, query);

    const idValue = node.querySelector('[data-log-id-value]');

    if (idValue) {
        idValue.textContent = `#${item.id}`;
    }

    const fullTime = node.querySelector('[data-log-full-time]');

    if (fullTime) {
        fullTime.dateTime = item.created_at;
        fullTime.textContent = item.created_at_display;
        fullTime.title = item.created_at_title;
    }

    const link = node.querySelector('[data-log-link]');

    if (link) {
        link.href = buildLogLink(item, page);
        link.textContent = t('admin.logs.entry.link');
    }

    const context = node.querySelector('[data-log-context]');

    if (context) {
        context.textContent = item.context_json;
    }

    return node;
}

function updateGroupSummary(group) {
    const summary = group.querySelector('[data-log-group-summary]');

    if (!summary) {
        return;
    }

    summary.textContent = t('admin.logs.day.summary', {
        date: group.dataset.logGroupLabel || '',
        entries: tn('admin.logs.day.entries', Number(group.dataset.logGroupCount || '0')),
        errors: tn('admin.logs.day.errors', Number(group.dataset.logGroupErrors || '0')),
    });
}

function findGroup(list, day) {
    for (const group of list.querySelectorAll('[data-log-group]')) {
        if (group.dataset.logGroupDate === day) {
            return group;
        }
    }

    return null;
}

function createGroup(list, item, active, today) {
    if (!groupTemplate) {
        return null;
    }

    const group = groupTemplate.content.firstElementChild.cloneNode(true);
    group.dataset.logGroupDate = item.day;
    group.dataset.logGroupLabel = item.day_label;
    group.dataset.logGroupCount = '0';
    group.dataset.logGroupErrors = '0';
    group.open = active || item.day === today;
    list.appendChild(group);

    return group;
}

function appendItems(list, items, page) {
    if (!list || !Array.isArray(items)) {
        return 0;
    }

    const query = list.dataset.logQuery || '';
    const active = list.dataset.logFiltersActive === 'true';
    const today = list.dataset.logToday || '';
    let added = 0;

    for (const item of items) {
        if (!item || document.getElementById(`log-${item.id}`)) {
            continue;
        }

        let group = findGroup(list, item.day);

        if (!group) {
            group = createGroup(list, item, active, today);
        }

        if (!group) {
            continue;
        }

        const entries = group.querySelector('[data-log-group-entries]');
        const entry = buildEntry(item, query, page);

        if (!entries || !entry) {
            continue;
        }

        entries.appendChild(entry);
        group.dataset.logGroupCount = String(Number(group.dataset.logGroupCount || '0') + 1);

        if (item.level === 'error') {
            group.dataset.logGroupErrors = String(Number(group.dataset.logGroupErrors || '0') + 1);
        }

        updateGroupSummary(group);
        added++;
    }

    return added;
}

async function loadMore(link) {
    if (loading) {
        return;
    }

    const list = currentList();
    const url = new URL(link.href, window.location.href);
    loading = true;
    link.setAttribute('aria-busy', 'true');
    setStatus('');

    try {
        const data = await api.get(url.pathname + url.search);

        if (!list || !list.isConnected) {
            return;
        }

        appendItems(list, data.items, Number(data.page) || 1);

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

async function copyContext(button) {
    const entry = button.closest('[data-log-id]');
    const context = entry ? entry.querySelector('[data-log-context]') : null;

    if (!context) {
        return;
    }

    try {
        if (!navigator.clipboard || typeof navigator.clipboard.writeText !== 'function') {
            throw new Error('clipboard_unavailable');
        }

        await navigator.clipboard.writeText(context.textContent || '');
        announce(t('admin.logs.copy_success'));
    } catch (error) {
        announce(t('admin.logs.copy_error'));
    }
}

function openAndScrollToFocus() {
    const target = document.querySelector('[data-log-focus]');

    if (!target || focused.has(target)) {
        return;
    }

    focused.add(target);
    target.open = true;

    let parent = target.parentElement;

    while (parent) {
        if (parent.tagName === 'DETAILS') {
            parent.open = true;
        }

        parent = parent.parentElement;
    }

    const summary = target.querySelector('summary');

    if (summary) {
        summary.focus({ preventScroll: true });
    }

    target.scrollIntoView({ block: 'center' });
}

function scheduleFocus() {
    if (focusScheduled) {
        return;
    }

    focusScheduled = true;
    window.requestAnimationFrame(() => {
        focusScheduled = false;
        openAndScrollToFocus();
    });
}

document.addEventListener('click', (event) => {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return;
    }

    if (!(event.target instanceof Element)) {
        return;
    }

    const loadMoreLink = event.target.closest('[data-log-load-more]');

    if (!loadMoreLink) {
        return;
    }

    event.preventDefault();
    event.stopPropagation();
    loadMore(loadMoreLink);
}, true);

document.addEventListener('click', (event) => {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return;
    }

    if (!(event.target instanceof Element)) {
        return;
    }

    const copyButton = event.target.closest('[data-log-copy]');

    if (copyButton) {
        copyContext(copyButton);
        return;
    }

    const expand = event.target.closest('[data-log-expand-all]');
    const collapse = event.target.closest('[data-log-collapse-all]');

    if (!expand && !collapse) {
        return;
    }

    const list = event.target.closest('[data-log-results-list]') || currentList();

    if (!list) {
        return;
    }

    for (const details of list.querySelectorAll('details')) {
        details.open = Boolean(expand);
    }
});

const results = document.querySelector('[data-live-search-results="admin-log-results"]');

if (results) {
    new MutationObserver(scheduleFocus).observe(results, { childList: true, subtree: true });
}

scheduleFocus();
