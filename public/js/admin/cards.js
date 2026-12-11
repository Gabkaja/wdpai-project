const details = document.getElementById('add-card');

if (details) {
    const openFromHash = () => {
        if (window.location.hash === '#add-card') {
            details.open = true;
        }
    };

    openFromHash();
    window.addEventListener('hashchange', openFromHash);

    const input = details.querySelector('[data-icon-input]');
    const preview = details.querySelector('[data-icon-preview]');

    if (input && preview) {
        const updatePreview = () => {
            preview.textContent = input.value.trim();
        };

        input.addEventListener('input', updatePreview);
        updatePreview();
    }
}
