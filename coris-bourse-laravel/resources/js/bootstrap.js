/**
 * Petit client HTTP pour les endpoints métier historiques.
 * Le jeton CSRF est lu dans la balise meta injectée par Blade et renvoyé
 * dans l'en-tête X-CSRF-Token, exactement comme le frontend d'origine.
 */
export function csrfToken() {
    return (
        document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? ''
    );
}

export function syncCsrfToken(token) {
    if (typeof token !== 'string' || token === '') return;

    document.querySelector('meta[name="csrf-token"]')?.setAttribute('content', token);
}

export async function api(path, options = {}) {
    const headers = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        ...options.headers,
    };

    if (options.body && !(options.body instanceof FormData)) {
        headers['Content-Type'] = 'application/json';
    }

    if (options.method && options.method !== 'GET') {
        headers['X-CSRF-Token'] = csrfToken();
    }

    const response = await fetch(path, {
        credentials: 'same-origin',
        ...options,
        headers,
        body:
            options.body && !(options.body instanceof FormData)
                ? JSON.stringify(options.body)
                : options.body,
    });

    let payload = null;

    try {
        payload = await response.json();
    } catch {
        payload = null;
    }

    if (!response.ok) {
        const error = new Error(payload?.message || 'La requête a échoué.');
        error.status = response.status;
        error.code = payload?.error;
        error.payload = payload;
        throw error;
    }

    return payload;
}

export function newIdempotencyKey() {
    if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
        return crypto.randomUUID();
    }

    // Repli RFC 4122 v4 pour les navigateurs sans crypto.randomUUID.
    const bytes = new Uint8Array(16);

    if (typeof crypto !== 'undefined' && typeof crypto.getRandomValues === 'function') {
        crypto.getRandomValues(bytes);
    } else {
        for (let index = 0; index < bytes.length; index += 1) {
            bytes[index] = Math.floor(Math.random() * 256);
        }
    }

    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;

    const hex = Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');

    return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
}

export function money(value, currency = 'XOF') {
    const amount = Number(value ?? 0);

    if (!Number.isFinite(amount)) {
        return `— ${currency}`;
    }

    return `${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(amount)} ${currency}`;
}

export function humanize(value) {
    if (value === null || value === undefined || value === '') return '—';

    return String(value)
        .replaceAll('_', ' ')
        .replace(/^./, (letter) => letter.toUpperCase());
}

export function formatDate(value) {
    if (!value) return '—';

    const date = new Date(String(value).replace(' ', 'T'));

    if (Number.isNaN(date.getTime())) return String(value);

    return new Intl.DateTimeFormat('fr-FR', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(date);
}
