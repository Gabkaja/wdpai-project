import { t } from '../i18n.js';

document.addEventListener('submit', (event) => {
    if (!(event.target instanceof HTMLFormElement) || !event.target.matches('form[data-card-delete]')) {
        return;
    }

    const name = event.target.dataset.cardName ?? '';

    if (!window.confirm(t('js.admin.cards.confirm_delete', { name }))) {
        event.preventDefault();
    }
});
