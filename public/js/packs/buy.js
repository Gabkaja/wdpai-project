import { api } from '../api.js';
import { t, tn } from '../i18n.js';
import { updatePoints, updateKickPoints, updateStock, config } from './state.js';
import { messageFor, fieldsMessage } from './messages.js';
import { setBusy, showMessage, announce } from './ui.js';

const form = document.querySelector('form[data-form="buy"]');
const messageEl = form ? form.querySelector('[data-message="buy"]') : null;
const quantityInput = form ? form.querySelector('input[name="quantity"]') : null;

if (form && messageEl && quantityInput) {
    if (!messageEl.id) {
        messageEl.id = 'packs-buy-message';
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const max = Math.max(1, Math.min(parseInt(quantityInput.max, 10) || config.maxPurchase, config.maxPurchase));
        const quantity = parseInt(quantityInput.value, 10);

        if (!Number.isInteger(quantity) || quantity < 1 || quantity > max) {
            const message = t('js.packs.quantity_range', { min: 1, max });
            showMessage(messageEl, 'error', message);
            announce(message);
            return;
        }

        quantityInput.removeAttribute('aria-invalid');
        quantityInput.removeAttribute('aria-describedby');
        showMessage(messageEl, 'status', '');
        setBusy(form, true);

        try {
            const data = await api.post('/api/packs/buy', { quantity });
            updatePoints(data.points);
            updateKickPoints(data.kick_points);
            updateStock(data.unopened_packs);
            const message = tn('js.packs.bought', data.purchased, { points: data.points_spent });
            showMessage(messageEl, 'status', message);
            announce(message);
        } catch (error) {
            const fieldMsg = fieldsMessage(error);
            if (fieldMsg) {
                quantityInput.setAttribute('aria-invalid', 'true');
                quantityInput.setAttribute('aria-describedby', messageEl.id);
                showMessage(messageEl, 'error', fieldMsg);
                announce(fieldMsg);
            } else {
                showMessage(messageEl, 'error', messageFor(error));
                announce(messageFor(error));
            }
        } finally {
            setBusy(form, false);
        }
    });
}
