import { initRevenueCharts, initDeleteForms } from './admin.js';
import { initCart } from './cart';
import { initReviews, initDelivery } from './customer';
import './bootstrap';
import { initCatalogSearch } from './catalog-search';
import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

export function formatVnd(amount) {
    return new Intl.NumberFormat('vi-VN', {
        style: 'currency',
        currency: 'VND',
        maximumFractionDigits: 0,
    }).format(amount);
}

export class ApiError extends Error {
    constructor(message, status, payload = null) {
        super(message);
        this.name = 'ApiError';
        this.status = status;
        this.payload = payload;
        this.errors = payload?.errors ?? {};
    }
}

export async function fetchJson(url, options = {}) {
    const target = new URL(url, window.location.href);

    if (target.origin !== window.location.origin) {
        throw new Error('Cross-origin API requests are not allowed.');
    }

    const method = (options.method ?? 'GET').toUpperCase();
    const headers = new Headers(options.headers ?? {});

    headers.set('Accept', 'application/json');
    headers.set('X-Requested-With', 'XMLHttpRequest');

    if (!['GET', 'HEAD', 'OPTIONS'].includes(method)) {
        const csrfToken = document
            .querySelector('meta[name="csrf-token"]')
            ?.getAttribute('content');

        if (csrfToken) {
            headers.set('X-CSRF-TOKEN', csrfToken);
        }
    }

    let body = options.body;

    if (
        body !== null &&
        typeof body === 'object' &&
        !(body instanceof FormData) &&
        !(body instanceof URLSearchParams) &&
        !(body instanceof Blob) &&
        !(body instanceof ArrayBuffer)
    ) {
        headers.set('Content-Type', 'application/json');
        body = JSON.stringify(body);
    }

    const response = await fetch(target.href, {
        ...options,
        method,
        headers,
        body,
        credentials: 'same-origin',
    });

    if (response.status === 204) {
        return null;
    }

    const contentType = response.headers.get('content-type') ?? '';

    const payload = contentType.includes('application/json')
        ? await response.json()
        : null;

    if (!response.ok) {
        throw new ApiError(
            payload?.message ?? 'Yêu cầu không thành công.',
            response.status,
            payload
        );
    }

    if (payload === null) {
        throw new ApiError(
            'Máy chủ không trả về dữ liệu JSON hợp lệ.',
            response.status
        );
    }

    return payload;
}

initCatalogSearch(fetchJson, formatVnd);

window.LTW01 = {
    formatVnd,
    fetchJson,
    ApiError,
};

if (window.fetch && window.AbortController) {
    document.querySelectorAll('form[data-review-form]').forEach(form => initReviews(form, fetchJson));
    document.querySelectorAll('form[data-quote-url]').forEach(form => initDelivery(form, fetchJson));
}

initCart(fetchJson);
initDeleteForms(document, window);

if (document.querySelector('canvas[data-revenue]')) {
    import('chart.js/auto')
        .then(({ default: Chart }) => initRevenueCharts(document, Chart))
        .catch(() => console.warn('Không tải được biểu đồ. Xem bảng doanh thu bên dưới.'));
}
