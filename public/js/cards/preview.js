import { formatNumber, t } from '../i18n.js';
import { createCardArt } from '../shared/card-art.js';

const dialog = document.querySelector('[data-card-preview-dialog]');
const panel = dialog ? dialog.querySelector('[data-card-preview-panel]') : null;
const closeButton = dialog ? dialog.querySelector('[data-card-preview-close]') : null;
const cardElement = dialog ? dialog.querySelector('[data-card-preview-card]') : null;
const rarityElement = dialog ? dialog.querySelector('[data-card-preview-rarity]') : null;
const nameElement = dialog ? dialog.querySelector('[data-card-preview-name]') : null;
const descriptionElement = dialog ? dialog.querySelector('[data-card-preview-description]') : null;
const factsElement = dialog ? dialog.querySelector('.card-preview__facts') : null;
const quantityRow = dialog ? dialog.querySelector('[data-card-preview-quantity-row]') : null;
const quantityElement = dialog ? dialog.querySelector('[data-card-preview-quantity]') : null;
const acquiredRow = dialog ? dialog.querySelector('[data-card-preview-acquired-row]') : null;
const acquiredElement = dialog ? dialog.querySelector('[data-card-preview-acquired]') : null;
const codeElement = dialog ? dialog.querySelector('[data-card-preview-code]') : null;
const detailsElement = dialog ? dialog.querySelector('[data-card-preview-details]') : null;
const hintElement = dialog ? dialog.querySelector('[data-card-preview-hint]') : null;

let activeTrigger = null;
let open = false;

function readData(element) {
    const data = element.dataset;

    return {
        id: data.cardId ?? '',
        name: data.cardName ?? '',
        code: data.cardCode ?? '',
        icon: data.cardIcon ?? '',
        rarity: data.cardRarity ?? 'common',
        rarityName: data.cardRarityName ?? '',
        description: data.cardDescription ?? '',
        image: data.cardImage ?? '',
        quantity: data.cardQuantity,
        acquired: data.cardAcquired ?? '',
        acquiredLabel: data.cardAcquiredLabel ?? '',
    };
}

function fill(data) {
    const rarity = data.rarity.replace(/[^a-z0-9-]/gi, '').toLowerCase() || 'common';

    panel.className = `card-preview__panel rarity-${rarity}`;
    cardElement.className = `card-preview__card rarity-${rarity}`;
    cardElement.replaceChildren(createCardArt({
        id: data.id,
        name: data.name,
        icon: data.icon,
        image_url: data.image,
    }, { loading: 'eager' }));
    cardElement.setAttribute('aria-label', t('js.card_preview.card_label', { name: data.name }));

    rarityElement.className = `rarity-badge card-preview__rarity rarity-${rarity}`;
    rarityElement.textContent = data.rarityName;
    nameElement.textContent = data.name;
    descriptionElement.textContent = data.description;
    descriptionElement.hidden = data.description.trim() === '';

    const hasQuantity = data.quantity !== undefined && data.quantity !== null && data.quantity !== '';
    quantityRow.hidden = !hasQuantity;
    quantityElement.textContent = hasQuantity ? formatNumber(Number(data.quantity)) : '';

    const hasAcquired = data.acquiredLabel !== '';
    acquiredRow.hidden = !hasAcquired;
    acquiredElement.textContent = hasAcquired ? data.acquiredLabel : '';
    if (hasAcquired && data.acquired !== '') {
        const time = document.createElement('time');
        time.dateTime = data.acquired;
        time.textContent = data.acquiredLabel;
        acquiredElement.replaceChildren(time);
    }

    codeElement.textContent = `#${data.code}`;
    detailsElement.href = `/cards/${encodeURIComponent(data.id)}`;
    factsElement.hidden = false;

    if (hintElement) {
        hintElement.textContent = '';
        hintElement.hidden = true;
    }
}

function focusableElements() {
    return Array.from(dialog.querySelectorAll('a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])'))
        .filter((element) => !element.hidden && element.getClientRects().length > 0);
}

function handleKeydown(event) {
    if (event.key !== 'Tab') {
        return;
    }

    const focusable = focusableElements();
    if (focusable.length === 0) {
        return;
    }

    const first = focusable[0];
    const last = focusable[focusable.length - 1];

    if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
    }
}

function closeDialog() {
    if (typeof dialog.close === 'function' && dialog.open) {
        dialog.close();
        return;
    }

    dialog.removeAttribute('open');
    handleClosed();
}

function handleClosed() {
    if (!open) {
        return;
    }

    open = false;
    document.body.classList.remove('card-preview-open');

    const trigger = activeTrigger;
    activeTrigger = null;

    if (trigger && trigger.isConnected) {
        trigger.focus({ preventScroll: true });
    }
}

function openPreview(trigger) {
    if (open || dialog.open) {
        return;
    }

    activeTrigger = trigger;
    open = true;
    fill(readData(trigger));
    document.body.classList.add('card-preview-open');

    if (typeof dialog.showModal === 'function') {
        dialog.showModal();
    } else {
        dialog.setAttribute('open', '');
    }

    cardElement.focus({ preventScroll: true });
}

if (dialog && panel && closeButton && cardElement && rarityElement && nameElement && descriptionElement && quantityRow && quantityElement && acquiredRow && acquiredElement && codeElement && detailsElement && factsElement) {
    closeButton.addEventListener('click', closeDialog);
    dialog.addEventListener('close', handleClosed);
    dialog.addEventListener('keydown', handleKeydown);
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            closeDialog();
        }
    });

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        const target = event.target instanceof Element ? event.target : null;
        const trigger = target ? target.closest('a[data-card-preview]') : null;

        if (!trigger || trigger.hasAttribute('download')) {
            return;
        }

        if (trigger.target && trigger.target !== '_self') {
            return;
        }

        event.preventDefault();
        openPreview(trigger);
    });
}
