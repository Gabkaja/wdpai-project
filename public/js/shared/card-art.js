export function createCardArt(card, options = {}) {
    if (card.image_url) {
        const image = document.createElement('img');
        image.className = 'card-art card-art--image';
        image.src = card.image_url;
        image.alt = card.name ?? '';
        image.width = 600;
        image.height = 840;
        image.loading = options.loading ?? 'lazy';
        image.decoding = 'async';
        return image;
    }

    const placeholder = document.createElement('span');
    placeholder.className = 'card-art card-art--placeholder';
    placeholder.setAttribute('aria-hidden', 'true');

    const pattern = document.createElement('span');
    pattern.className = 'card-art__pattern';

    const frame = document.createElement('span');
    frame.className = 'card-art__frame';

    const icon = document.createElement('span');
    icon.className = 'card-art__icon icon';
    icon.textContent = card.icon ?? '';

    const bar = document.createElement('span');
    bar.className = 'card-art__bar';

    placeholder.append(pattern, frame, icon, bar);

    return placeholder;
}
