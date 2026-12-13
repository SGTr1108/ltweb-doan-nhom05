export function initCart(fetchJson) {
    const checkout = document.querySelector('#checkout-form');
    if (checkout) {
        const showMethod = () => {
            const method = checkout.elements.hinh_thuc_nhan_hang.value;
            checkout.querySelector('#dorm-selector-box').hidden = method !== 'giao_ky_tuc_xa';
            checkout.querySelector('#address-selector-box').hidden = method !== 'giao_ngoai_ky_tuc_xa';
        };
        checkout.addEventListener('change', showMethod);
        showMethod();
    }

    document.querySelector('[data-confirm-cancel]')?.form.addEventListener('submit', event => {
        if (!window.confirm('Bạn chắc chắn muốn hủy đơn hàng này?')) event.preventDefault();
    });

    // Keep normal form submission and the server-side idempotency key.
    document.querySelectorAll?.('form[data-submit-once]').forEach(form => {
        const reset = () => {
            form.removeAttribute('aria-busy');
            form.querySelector('button').disabled = false;
        };
        window.addEventListener('pageshow', reset);
        form.addEventListener('submit', event => {
            if (form.getAttribute('aria-busy') === 'true') {
                event.preventDefault();
                return;
            }
            form.setAttribute('aria-busy', 'true');
            form.querySelector('button').disabled = true;
        });
    });

    const region = document.querySelector('#cart-region');
    if (!region || !window.fetch) return;
    region.addEventListener('submit', async event => {
        const form = event.target;
        if (!form.matches('[data-cart]')) return;
        event.preventDefault();
        if (region.inert) return;
        region.inert = true;
        region.setAttribute('aria-busy', 'true');
        let changed = false;
        try {
            await fetchJson(form.dataset.api, { method: 'POST', body: new FormData(form) });
            changed = true;
            // Reuse escaped Blade markup for prices, warnings, empty cart and coupon forms.
            const response = await fetch(location.href, { cache: 'no-store', mode: 'same-origin' });
            if (!response.ok || response.redirected) throw new Error();
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const next = page.querySelector('#cart-region');
            if (!next) throw new Error();
            region.replaceChildren(...next.childNodes);
        } catch (error) {
            region.querySelector('#cart-alert-box').textContent = changed
                ? 'Giỏ đã thay đổi. Tải lại trang để xem số liệu mới.'
                : error.message || 'Không cập nhật được giỏ hàng.';
        } finally {
            region.inert = false;
            region.setAttribute('aria-busy', 'false');
        }
    });
}
