import { formatNumber, t } from '../i18n.js';
import { createCardArt } from '../shared/card-art.js';
import { prefersReducedEffects } from '../ui/lite.js';

const SHINE = {
    common: 0,
    rare: 0.35,
    epic: 0.55,
    legendary: 0.8,
};
const DRAG_TILT = 16;
const KEY_TILT = 14;
const HOVER_TILT = 4;
const POSE_PROPERTIES = ['--rx', '--ry', '--shine-x', '--shine-y', '--shine-opacity'];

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
let activeRarity = 'common';
let controller = null;
let drag = null;
let keyboard = { x: 0, y: 0 };
let raf = null;
let currentPose = { rx: 0, ry: 0, shineX: 50, shineY: 50, shineOpacity: 0 };
let targetPose = { rx: 0, ry: 0, shineX: 50, shineY: 50, shineOpacity: 0 };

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
        locked: data.cardLocked === 'true',
    };
}

function clamp(value, min, max) {
    return Math.min(max, Math.max(min, value));
}

function applyPose(pose) {
    cardElement.style.setProperty('--rx', `${pose.rx.toFixed(2)}deg`);
    cardElement.style.setProperty('--ry', `${pose.ry.toFixed(2)}deg`);
    cardElement.style.setProperty('--shine-x', pose.shineX.toFixed(1));
    cardElement.style.setProperty('--shine-y', pose.shineY.toFixed(1));
    cardElement.style.setProperty('--shine-opacity', pose.shineOpacity.toFixed(2));
}

function clearPose() {
    for (const property of POSE_PROPERTIES) {
        cardElement.style.removeProperty(property);
    }
    currentPose = { rx: 0, ry: 0, shineX: 50, shineY: 50, shineOpacity: 0 };
    targetPose = { rx: 0, ry: 0, shineX: 50, shineY: 50, shineOpacity: 0 };
}

function schedulePose(pose) {
    targetPose = pose;

    if (raf !== null) {
        return;
    }

    raf = window.requestAnimationFrame(() => {
        raf = null;
        currentPose = targetPose;
        applyPose(currentPose);
    });
}

function restPose() {
    schedulePose({
        rx: 0,
        ry: 0,
        shineX: targetPose.shineX,
        shineY: targetPose.shineY,
        shineOpacity: 0,
    });
}

function shineBase() {
    return SHINE[activeRarity] ?? 0;
}

function fill(data) {
    const rarity = data.rarity.replace(/[^a-z0-9-]/gi, '').toLowerCase() || 'common';

    if (raf !== null) {
        window.cancelAnimationFrame(raf);
        raf = null;
    }
    clearPose();

    activeRarity = rarity;
    panel.className = `card-preview__panel rarity-${rarity}`;
    cardElement.className = `card-preview__card rarity-${rarity}`;
    cardElement.replaceChildren(createCardArt({
        id: data.id,
        name: data.name,
        icon: data.icon,
        image_url: data.image,
    }, { loading: 'eager' }));
    cardElement.setAttribute('aria-label', t('js.card_preview.card_label', { name: data.name }));
    cardElement.removeAttribute('aria-describedby');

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

function isRotating() {
    return drag !== null || keyboard.x !== 0 || keyboard.y !== 0;
}

function stopRotation() {
    if (drag !== null) {
        const pointerId = drag.pointerId;
        drag = null;
        cardElement.classList.remove('card-preview__card--dragging');
        try {
            if (cardElement.hasPointerCapture(pointerId)) {
                cardElement.releasePointerCapture(pointerId);
            }
        } catch {
        }
    }

    keyboard = { x: 0, y: 0 };
    restPose();
}

function handlePointerDown(event) {
    if (drag !== null || !event.isPrimary) {
        return;
    }
    if (event.pointerType === 'mouse' && event.button !== 0) {
        return;
    }

    event.preventDefault();
    cardElement.focus({ preventScroll: true });
    drag = { pointerId: event.pointerId, rect: cardElement.getBoundingClientRect() };
    cardElement.classList.add('card-preview__card--dragging');

    try {
        cardElement.setPointerCapture(event.pointerId);
    } catch {
    }

    updatePoseFromPointer(event, true);
}

function updatePoseFromPointer(event, dragging) {
    const rect = drag ? drag.rect : cardElement.getBoundingClientRect();
    if (rect.width <= 0 || rect.height <= 0) {
        return;
    }

    const nx = clamp((event.clientX - rect.left) / rect.width, 0, 1);
    const ny = clamp((event.clientY - rect.top) / rect.height, 0, 1);
    const tilt = dragging ? DRAG_TILT : HOVER_TILT;
    const base = shineBase();

    schedulePose({
        rx: (0.5 - ny) * 2 * tilt,
        ry: (nx - 0.5) * 2 * tilt,
        shineX: nx * 100,
        shineY: ny * 100,
        shineOpacity: base > 0 ? base * (dragging ? 1 : 0.55) : 0,
    });
}

function handlePointerMove(event) {
    if (drag !== null) {
        if (event.pointerId === drag.pointerId) {
            updatePoseFromPointer(event, true);
        }
        return;
    }

    if (event.pointerType !== 'touch') {
        updatePoseFromPointer(event, false);
    }
}

function handlePointerEnd(event) {
    if (drag === null || event.pointerId !== drag.pointerId) {
        return;
    }

    const pointerId = drag.pointerId;
    drag = null;
    cardElement.classList.remove('card-preview__card--dragging');

    try {
        if (cardElement.hasPointerCapture(pointerId)) {
            cardElement.releasePointerCapture(pointerId);
        }
    } catch {
    }

    if (keyboard.x === 0 && keyboard.y === 0) {
        restPose();
    } else {
        applyKeyboardPose();
    }
}

function handlePointerLeave() {
    if (drag === null && keyboard.x === 0 && keyboard.y === 0) {
        restPose();
    }
}

function applyKeyboardPose() {
    const base = shineBase();
    const x = keyboard.x;
    const y = keyboard.y;

    if (x === 0 && y === 0) {
        restPose();
        return;
    }

    schedulePose({
        rx: y * KEY_TILT,
        ry: x * KEY_TILT,
        shineX: 50 + x * 40,
        shineY: 50 + y * 40,
        shineOpacity: base,
    });
}

function handleCardKeydown(event) {
    if (event.altKey || event.ctrlKey || event.metaKey) {
        return;
    }

    if (event.key === 'ArrowLeft') {
        keyboard.x = -1;
    } else if (event.key === 'ArrowRight') {
        keyboard.x = 1;
    } else if (event.key === 'ArrowUp') {
        keyboard.y = -1;
    } else if (event.key === 'ArrowDown') {
        keyboard.y = 1;
    } else {
        return;
    }

    event.preventDefault();
    applyKeyboardPose();
}

function handleCardKeyup(event) {
    if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
        keyboard.x = 0;
    } else if (event.key === 'ArrowUp' || event.key === 'ArrowDown') {
        keyboard.y = 0;
    } else {
        return;
    }

    applyKeyboardPose();
}

function handleCardBlur() {
    keyboard = { x: 0, y: 0 };
    if (drag === null) {
        restPose();
    }
}

function startInteraction(rarity) {
    activeRarity = rarity;

    if (prefersReducedEffects()) {
        cardElement.classList.add('card-preview__card--static');
        return;
    }

    controller = new AbortController();
    const { signal } = controller;

    cardElement.classList.add('card-preview__card--interactive');
    if (hintElement) {
        hintElement.textContent = t('js.card_preview.drag_hint');
        hintElement.hidden = false;
        cardElement.setAttribute('aria-describedby', 'card-preview-hint');
    }

    cardElement.addEventListener('pointerdown', handlePointerDown, { signal });
    cardElement.addEventListener('pointermove', handlePointerMove, { signal });
    cardElement.addEventListener('pointerup', handlePointerEnd, { signal });
    cardElement.addEventListener('pointercancel', handlePointerEnd, { signal });
    cardElement.addEventListener('lostpointercapture', handlePointerEnd, { signal });
    cardElement.addEventListener('pointerleave', handlePointerLeave, { signal });
    cardElement.addEventListener('keydown', handleCardKeydown, { signal });
    cardElement.addEventListener('keyup', handleCardKeyup, { signal });
    cardElement.addEventListener('blur', handleCardBlur, { signal });
}

function destroyInteraction() {
    if (controller !== null) {
        controller.abort();
        controller = null;
    }

    if (drag !== null) {
        const pointerId = drag.pointerId;
        drag = null;
        try {
            if (cardElement.hasPointerCapture(pointerId)) {
                cardElement.releasePointerCapture(pointerId);
            }
        } catch {
        }
    }

    keyboard = { x: 0, y: 0 };

    if (raf !== null) {
        window.cancelAnimationFrame(raf);
        raf = null;
    }

    cardElement.classList.remove('card-preview__card--dragging', 'card-preview__card--interactive', 'card-preview__card--static');
    clearPose();
    cardElement.removeAttribute('aria-describedby');

    if (hintElement) {
        hintElement.textContent = '';
        hintElement.hidden = true;
    }
}

function focusableElements() {
    return Array.from(dialog.querySelectorAll('a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])'))
        .filter((element) => !element.hidden && element.getClientRects().length > 0);
}

function handleDialogKeydown(event) {
    if (event.key === 'Escape') {
        if (isRotating()) {
            event.preventDefault();
            stopRotation();
            return;
        }

        if (typeof dialog.showModal !== 'function') {
            event.preventDefault();
            closeDialog();
        }
        return;
    }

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
    destroyInteraction();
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
    const data = readData(trigger);
    const rarity = data.rarity.replace(/[^a-z0-9-]/gi, '').toLowerCase() || 'common';
    fill(data);
    document.body.classList.add('card-preview-open');
    startInteraction(rarity);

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
    dialog.addEventListener('keydown', handleDialogKeydown);
    dialog.addEventListener('cancel', (event) => {
        if (isRotating()) {
            event.preventDefault();
            stopRotation();
        }
    });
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
