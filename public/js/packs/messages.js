import { t } from '../i18n.js';

function fieldLabels() {
    return {
        quantity: t('js.field.quantity'),
        count: t('js.field.count'),
        reveal_mode: t('js.field.reveal_mode'),
        multi_open_mode: t('js.field.multi_open_mode'),
        sound_enabled: t('js.field.sound_enabled'),
        sound_volume: t('js.field.sound_volume'),
        offset: t('js.field.offset'),
        limit: t('js.field.limit'),
        current_password: t('js.field.current_password'),
        new_password: t('js.field.new_password'),
        new_password_confirm: t('js.field.new_password_confirm'),
        collection_visibility: t('js.field.collection_visibility'),
        lite_mode: t('js.field.lite_mode'),
        sort: t('js.field.sort'),
        q: t('js.field.q'),
        rarity: t('js.field.rarity'),
        avatar: t('js.field.avatar'),
    };
}

export function messageFor(error) {
    if (error && error.code === 'network_error') {
        return t('js.api.network_error');
    }

    if (error && error.code === 'timeout') {
        return t('js.api.timeout');
    }

    if (error && error.code === 'bad_response') {
        return t('js.api.bad_response');
    }

    if (error && typeof error.message === 'string' && error.message !== '') {
        return error.message;
    }

    return t('js.api.fallback');
}

export function fieldsMessage(error) {
    if (error && error.code === 'validation_failed' && error.fields && typeof error.fields === 'object') {
        const labels = fieldLabels();
        const parts = [];

        for (const [field, msg] of Object.entries(error.fields)) {
            const label = Object.prototype.hasOwnProperty.call(labels, field) ? labels[field] : field;
            parts.push(t('js.error.field_message', { field: label, message: msg }));
        }

        if (parts.length > 0) {
            return parts.join(' ');
        }
    }

    return null;
}
