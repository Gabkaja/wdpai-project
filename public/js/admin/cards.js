import './delete-card.js';

for (const form of document.querySelectorAll('[data-card-form]')) {
    const input = form.querySelector('[data-icon-input]');
    const preview = form.querySelector('[data-icon-preview]');

    if (!input || !preview) {
        continue;
    }

    const updatePreview = () => {
        preview.textContent = input.value.trim();
    };

    input.addEventListener('input', updatePreview);
    updatePreview();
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
