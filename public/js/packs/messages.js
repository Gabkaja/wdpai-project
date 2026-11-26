export function messageFor(error) {
    if (error && typeof error.message === 'string' && error.message !== '') {
        return error.message;
    }

    switch (error.code) {
        case 'network_error':
            return 'Network error. Please try again.';
        case 'timeout':
            return 'Request timed out. Please try again.';
        case 'bad_response':
            return 'Invalid server response.';
        default:
            return 'An error occurred.';
    }
}

export function fieldsMessage(error) {
    if (error.code === 'validation_failed' && error.fields && typeof error.fields === 'object') {
        const parts = [];
        for (const [field, msg] of Object.entries(error.fields)) {
            parts.push(`${field}: ${msg}`);
        }
        if (parts.length > 0) {
            return parts.join(' ');
        }
    }
    return null;
}
