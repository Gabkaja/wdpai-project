(() => {
    const form = document.querySelector('[data-profile-collection-form]');
    const sort = document.querySelector('[data-profile-collection-sort]');

    if (!form || !sort) {
        return;
    }

    sort.addEventListener('change', () => {
        form.submit();
    });
})();
