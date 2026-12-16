import { formatNumber, t } from '../i18n.js';
import { createCardArt } from './card-art.js';

function setOptionalData(element, name, value) {
    if (value !== undefined && value !== null && value !== '') {
        element.dataset[name] = String(value);
    }
}

export function createCardTile(item, options = {}) {
    const card = item.card ?? item;
    const rarity = card.rarity_code ?? '';
    const locked = item.locked === true || item.locked === 'true';
    const quantity = item.quantity !== undefined && item.quantity !== null ? Number(item.quantity) : null;

    const listItem = document.createElement('li');
    listItem.className = 'card-tile-item';

    const link = document.createElement('a');
    link.className = `card-tile rarity-${rarity}${locked ? ' card-tile--locked' : ''}`;
    link.href = `/cards/${encodeURIComponent(String(card.id))}`;
    link.setAttribute('data-card-preview', '');

    setOptionalData(link, 'cardId', card.id);
    setOptionalData(link, 'cardName', card.name);
    setOptionalData(link, 'cardCode', card.code);
    setOptionalData(link, 'cardIcon', card.icon);
    setOptionalData(link, 'cardRarity', rarity);
    setOptionalData(link, 'cardRarityName', card.rarity_name);
    setOptionalData(link, 'cardDescription', card.description);
    setOptionalData(link, 'cardImage', card.image_url);
    if (quantity !== null && Number.isFinite(quantity)) {
        setOptionalData(link, 'cardQuantity', quantity);
    }
    setOptionalData(link, 'cardAcquired', item.acquired_at);
    setOptionalData(link, 'cardAcquiredLabel', item.acquired_at_label);
    if (locked) {
        link.dataset.cardLocked = 'true';
    }

    const artWrap = document.createElement('span');
    artWrap.className = 'card-tile__art';

    const code = document.createElement('span');
    code.className = 'card-tile__code';
    code.textContent = `#${card.code ?? ''}`;
    artWrap.appendChild(code);

    if (quantity !== null && Number.isFinite(quantity) && quantity > 0) {
        const quantityBadge = document.createElement('span');
        quantityBadge.className = 'card-tile__quantity';
        quantityBadge.textContent = `×${formatNumber(quantity)}`;
        artWrap.appendChild(quantityBadge);
    }

    artWrap.appendChild(createCardArt(card, { loading: options.loading }));

    if (locked) {
        const lock = document.createElement('span');
        lock.className = 'card-tile__lock';
        lock.setAttribute('aria-hidden', 'true');
        const lockIcon = document.createElement('span');
        lockIcon.className = 'icon';
        lockIcon.textContent = 'lock';
        lock.appendChild(lockIcon);
        artWrap.appendChild(lock);
    }

    const body = document.createElement('span');
    body.className = 'card-tile__body';

    const rarityBadge = document.createElement('span');
    rarityBadge.className = 'rarity-badge card-tile__rarity';
    rarityBadge.textContent = card.rarity_name ?? '';

    const name = document.createElement('h3');
    name.className = 'card-tile__name';
    name.textContent = card.name ?? '';

    body.append(rarityBadge, name);

    if (options.showDescription && card.description) {
        const description = document.createElement('span');
        description.className = 'card-tile__description';
        description.textContent = card.description;
        body.appendChild(description);
    }

    if (locked || item.acquired_at_label) {
        const meta = document.createElement('span');
        meta.className = 'card-tile__meta';
        const metaItem = document.createElement('span');
        metaItem.className = 'card-tile__meta-item';

        if (locked) {
            metaItem.textContent = t('js.collection.not_owned');
        } else {
            metaItem.textContent = t('js.collection.acquired', { date: item.acquired_at_label });
        }

        meta.appendChild(metaItem);
        body.appendChild(meta);
    }

    link.append(artWrap, body);
    listItem.appendChild(link);

    return listItem;
}
