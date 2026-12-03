import { api } from '../api.js';
import { t, formatDateTime } from '../i18n.js';
import { messageFor } from './messages.js';
import { showMessage, announce } from './ui.js';
import { isLite } from '../ui/lite.js';

const section = document.querySelector('#history-details');
const list = section ? section.querySelector('ol[data-history-list]') : null;
const loadMore = section ? section.querySelector('button[data-action="load-more"]') : null;
const template = section ? section.querySelector('template[data-template="history-item"]') : null;
const messageEl = section ? section.querySelector('[data-message="history"]') : null;

const rarityLevels = {};
const rarityJson = document.querySelector('script[data-rarities]');
if (rarityJson) {
    try {
        for (const entry of JSON.parse(rarityJson.textContent)) {
            rarityLevels[entry.code] = entry.level;
        }
    } catch (error) {}
}

const displayedIds = new Set();

function buildItems(openings) {
    const nodes = [];
    let added = 0;

    for (const opening of openings) {
        const id = String(opening.id);
        if (displayedIds.has(id)) {
            continue;
        }
        displayedIds.add(id);
        nodes.push(renderOpening(opening));
        added++;
    }

    return { nodes, added };
}

export function prependOpenings(openings) {
    if (!list) {
        return 0;
    }

    const { nodes, added } = buildItems(openings);
    if (added === 0) {
        return 0;
    }

    list.prepend(...nodes.reverse());

    if (loadMore) {
        const offset = parseInt(loadMore.dataset.nextOffset, 10) || 0;
        loadMore.dataset.nextOffset = String(offset + added);
    }

    return added;
}

function appendOpenings(openings) {
    if (!list) {
        return 0;
    }

    const { nodes, added } = buildItems(openings);
    if (added > 0) {
        list.append(...nodes);
    }

    return added;
}

function renderOpening(opening) {
    const clone = document.importNode(template.content, true);
    const item = clone.querySelector('.pack-history__item');
    item.dataset.openingId = String(opening.id);

    const link = clone.querySelector('.pack-history__link');
    link.href = `/packs/${opening.id}`;

    const time = clone.querySelector('.pack-history__time');
    time.dateTime = opening.opened_at;
    time.textContent = formatDateTime(opening.opened_at);

    const title = clone.querySelector('.pack-history__title');
    title.textContent = t('js.history.opening', { id: opening.id });

    const cardsList = clone.querySelector('.pack-history__cards');
    cardsList.replaceChildren();
    for (const entry of opening.cards) {
        const card = entry.card;
        const li = document.createElement('li');
        li.className = 'pack-history__card';

        const chip = document.createElement('span');
        chip.className = `rarity-chip rarity-chip--level-${rarityLevels[card.rarity_code] ?? 1}`;
        chip.textContent = card.rarity_code.toUpperCase();
        li.appendChild(chip);

        const name = document.createElement('span');
        name.className = 'pack-history__card-name';
        name.textContent = card.name;
        li.appendChild(name);

        if (entry.is_new) {
            const badge = document.createElement('span');
            badge.className = 'pack-history__new';
            badge.setAttribute('aria-label', t('js.history.new_card_label'));
            badge.textContent = t('js.common.new_badge');
            li.appendChild(badge);
        }

        cardsList.appendChild(li);
    }

    return item;
}

if (list && loadMore && template) {
    list.querySelectorAll('li[data-opening-id]').forEach((item) => {
        if (item.dataset.openingId) {
            displayedIds.add(item.dataset.openingId);
        }
    });

    let loading = false;
    let retryBtn = null;

    function removeRetry() {
        if (retryBtn) {
            retryBtn.remove();
            retryBtn = null;
        }
    }

    loadMore.addEventListener('click', async () => {
        if (loading) {
            return;
        }
        removeRetry();
        loading = true;
        loadMore.setAttribute('aria-busy', 'true');

        const offset = parseInt(loadMore.dataset.nextOffset, 10) || 0;
        const limit = isLite() ? 12 : 10;

        try {
            const data = await api.get(`/api/packs/history?offset=${offset}&limit=${limit}`);
            appendOpenings(data.items);
            loadMore.dataset.nextOffset = String(data.next_offset);
            if (data.has_more === false) {
                loadMore.hidden = true;
            }
            if (messageEl) {
                showMessage(messageEl, 'status', '');
            }
        } catch (error) {
            removeRetry();
            if (messageEl) {
                showMessage(messageEl, 'error', messageFor(error));
            }
            announce(messageFor(error));
            retryBtn = document.createElement('button');
            retryBtn.type = 'button';
            retryBtn.textContent = t('js.common.retry');
            retryBtn.className = 'button button--secondary';
            retryBtn.addEventListener('click', () => {
                removeRetry();
                loadMore.click();
            });
            loadMore.after(retryBtn);
        } finally {
            loading = false;
            loadMore.setAttribute('aria-busy', 'false');
        }
    });
}
