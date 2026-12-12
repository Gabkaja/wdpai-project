import './delete-card.js';

for (const form of document.querySelectorAll('[data-card-form]')) {
    const input = form.querySelector('[data-icon-input]');
    const preview = form.querySelector('[data-icon-preview]');

    if (input && preview) {
        const updatePreview = () => {
            preview.textContent = input.value.trim();
        };

        input.addEventListener('input', updatePreview);
        updatePreview();
    }

    const imageInput = form.querySelector('[data-image-input]');
    const imagePreview = form.querySelector('[data-image-preview]');
    const removeImage = form.querySelector('[data-image-remove]');

    if (!imageInput || !imagePreview) {
        continue;
    }

    const existingImage = imagePreview.querySelector('img');
    const existingUrl = existingImage ? existingImage.getAttribute('src') : null;
    let objectUrl = null;

    const renderImage = (url) => {
        if (!url) {
            imagePreview.replaceChildren();
            imagePreview.hidden = true;
            return;
        }

        const image = document.createElement('img');
        image.className = 'admin-form__image';
        image.src = url;
        image.alt = '';
        image.width = 600;
        image.height = 840;
        imagePreview.replaceChildren(image);
        imagePreview.hidden = false;
    };

    const releaseObjectUrl = () => {
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = null;
        }
    };

    if (existingUrl) {
        imagePreview.hidden = false;
    } else {
        imagePreview.hidden = true;
    }

    imageInput.addEventListener('change', () => {
        const file = imageInput.files && imageInput.files[0];

        if (!file) {
            releaseObjectUrl();
            renderImage(existingUrl);

            return;
        }

        if (removeImage) {
            removeImage.checked = false;
        }

        releaseObjectUrl();
        objectUrl = URL.createObjectURL(file);
        renderImage(objectUrl);
    });

    if (removeImage) {
        removeImage.addEventListener('change', () => {
            if (!removeImage.checked) {
                renderImage(existingUrl);
                return;
            }

            releaseObjectUrl();
            imageInput.value = '';
            renderImage(null);
        });
    }
}

const details = document.getElementById('add-card');

if (details) {
    const openFromHash = () => {
        if (window.location.hash === '#add-card') {
            details.open = true;
        }
    };

    openFromHash();
    window.addEventListener('hashchange', openFromHash);
}
