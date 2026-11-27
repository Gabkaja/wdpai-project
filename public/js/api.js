import { t } from './i18n.js';

class ApiError extends Error {
    constructor(status, code, message, fields = {}) {
        super(message);
        this.status = status;
        this.code = code;
        this.fields = fields;
    }
}

function headers(isFormData = false) {
    const tokenEl = document.querySelector('meta[name="csrf-token"]');
    const result = {
        Accept: 'application/json',
    };

    if (!isFormData) {
        result['Content-Type'] = 'application/json';
    }

    if (tokenEl) {
        result['X-CSRF-Token'] = tokenEl.content;
    }

    return result;
}

async function request(url, options) {
    const controller = new AbortController();
    const timeoutId = setTimeout(() => controller.abort(), 10000);
    const isFormData = options.body instanceof FormData;

    try {
        const response = await fetch(url, {
            ...options,
            headers: { ...headers(isFormData), ...(options.headers || {}) },
            credentials: 'same-origin',
            signal: controller.signal,
        });

        clearTimeout(timeoutId);

        const text = await response.text();
        let data;

        try {
            data = JSON.parse(text);
        } catch (error) {
            throw new ApiError(response.status, 'bad_response', t('js.api.bad_response'));
        }

        if (!response.ok) {
            const error = data && data.error ? data.error : {};
            throw new ApiError(
                response.status,
                error.code || 'internal_error',
                error.message || t('js.api.fallback'),
                error.fields || {}
            );
        }

        if (!data || data.ok !== true || data.data === undefined) {
            throw new ApiError(response.status, 'bad_response', t('js.api.bad_response'));
        }

        return data.data;
    } catch (error) {
        clearTimeout(timeoutId);

        if (error instanceof ApiError) {
            throw error;
        }

        if (error.name === 'AbortError') {
            throw new ApiError(0, 'timeout', t('js.api.timeout'));
        }

        throw new ApiError(0, 'network_error', t('js.api.network_error'));
    }
}

export const api = {
    get(url) {
        return request(url, { method: 'GET' });
    },

    post(url, body) {
        const isFormData = body instanceof FormData;

        return request(url, {
            method: 'POST',
            body: isFormData ? body : JSON.stringify(body),
        });
    },
};
