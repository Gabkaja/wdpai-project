let currentCatalog = null;
let currentLang = 'en';
let pluralRules = null;

function normalizeLang(lang) {
    return typeof lang === 'string' && lang.toLowerCase().startsWith('pl') ? 'pl' : 'en';
}

function locale() {
    return currentLang === 'pl' ? 'pl-PL' : 'en-GB';
}

function substitute(value, params) {
    return String(value).replace(/\{([A-Za-z0-9_]+)\}/g, (match, name) => (
        Object.prototype.hasOwnProperty.call(params, name) ? String(params[name]) : match
    ));
}

function ensure() {
    if (currentCatalog !== null) {
        return;
    }

    if (typeof document === 'undefined') {
        init({}, 'en');
        return;
    }

    const element = document.getElementById('i18n-data');
    const lang = document.documentElement.lang || 'en';

    if (!element) {
        init({}, lang);
        return;
    }

    try {
        init(JSON.parse(element.textContent || '{}'), lang);
    } catch (error) {
        init({}, lang);
    }
}

export function init(catalog = {}, lang = 'en') {
    currentCatalog = catalog && typeof catalog === 'object' ? catalog : {};
    currentLang = normalizeLang(lang);
    pluralRules = new Intl.PluralRules(currentLang);
}

export function t(key, params = {}) {
    ensure();

    const value = currentCatalog[key];

    if (value === undefined) {
        return key;
    }

    if (value !== null && typeof value === 'object') {
        return substitute(value.other ?? key, params);
    }

    return substitute(value, params);
}

export function tn(key, count, params = {}) {
    ensure();

    const value = currentCatalog[key];

    if (value === undefined) {
        return key;
    }

    const merged = { ...params, count };

    if (value !== null && typeof value === 'object') {
        const category = pluralRules.select(count);
        return substitute(value[category] ?? value.other ?? key, merged);
    }

    return substitute(value, merged);
}

export function formatNumber(number, decimals = 0) {
    ensure();

    return new Intl.NumberFormat(locale(), {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
        useGrouping: true,
    }).format(number);
}

export function formatDateTime(isoString) {
    ensure();

    const date = new Date(isoString);

    if (Number.isNaN(date.getTime())) {
        return '';
    }

    const parts = new Intl.DateTimeFormat(locale(), {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
        timeZone: 'UTC',
    }).formatToParts(date).reduce((result, part) => {
        result[part.type] = part.value;
        return result;
    }, {});

    const hour = parts.hour === '24' ? '00' : parts.hour;

    if (currentLang === 'pl') {
        return `${parts.day}.${parts.month}.${parts.year} ${hour}:${parts.minute}`;
    }

    return `${parts.year}-${parts.month}-${parts.day} ${hour}:${parts.minute}`;
}
