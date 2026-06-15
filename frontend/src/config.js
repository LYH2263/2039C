export const API_BASE_URL = 'http://localhost:8000/api';

const RAW_SYMBOL = Symbol('rawHtml');

export function escapeHtml(text) {
    if (text == null) return '';
    return String(text)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

export function safe(htmlStr) {
    return { [RAW_SYMBOL]: true, value: String(htmlStr) };
}

export function html(strings, ...values) {
    let result = strings[0];
    for (let i = 0; i < values.length; i++) {
        const val = values[i];
        if (val != null && typeof val === 'object' && val[RAW_SYMBOL]) {
            result += val.value;
        } else {
            result += escapeHtml(val);
        }
        result += strings[i + 1];
    }
    return result;
}

export async function fetchApi(endpoint, options = {}) {
    options.credentials = 'include';
    options.headers = {
        'Content-Type': 'application/json',
        ...options.headers
    };

    const response = await fetch(`${API_BASE_URL}${endpoint}`, options);

    if (response.status === 401) {
        if (window.location.pathname.includes('/admin/')) {
            window.location.href = '/admin/login.html';
        }
    }

    const data = await response.json();

    if (!response.ok) {
        throw new Error(data.error || 'Request failed');
    }

    return data;
}

export function formatDate(dateString) {
    return new Date(dateString).toLocaleString();
}
