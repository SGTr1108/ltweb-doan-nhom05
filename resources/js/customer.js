export function renderQuote(target, quote) {
    const distance = quote.khoang_cach_met == null ? '' : ' · ' + (quote.khoang_cach_met / 1000).toFixed(2) + ' km';
    const fee = new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' }).format(quote.phi_giao_hang);
    const expiry = new Date(quote.het_han_luc).toLocaleTimeString('vi-VN');
    target.textContent = [quote.dia_chi_snapshot, fee + distance, 'Hiệu lực đến ' + expiry].join(' · ');
}

// GI04 attaches this to the real checkout form, without intercepting order submission.
export function initDelivery(form, fetchJson) {
    const button = form.querySelector('[data-quote-button]');
    const output = form.querySelector('[data-quote-status]');
    if (!button || !output) return;
    let current;
    function clear() {
        current?.abort();
        current = null;
        output.textContent = '';
    }
    form.addEventListener('input', clear);
    button.addEventListener('click', async event => {
        event.preventDefault();
        clear();
        const request = current = new AbortController();
        const fields = new FormData(form);
        const method = fields.get('hinh_thuc_nhan_hang');
        const body = { hinh_thuc_nhan_hang: method };
        if (method === 'giao_ky_tuc_xa') body.khu_ky_tuc_xa_id = fields.get('khu_ky_tuc_xa_id');
        if (method === 'giao_ngoai_ky_tuc_xa') body.dia_chi_id = fields.get('dia_chi_id');
        output.textContent = 'Đang tính phí…';
        try {
            const { data } = await fetchJson(form.dataset.quoteUrl, { method: 'POST', body, signal: request.signal });
            if (request === current) renderQuote(output, data);
        } catch (error) {
            if (request === current) output.textContent = error.message;
        }
    });
}

export function initReviews(form, fetchJson) {
    const status = document.querySelector('[data-review-status]');
    const rating = document.querySelector('[data-review-rating]');
    if (!rating || !status) return;
    form.addEventListener('submit', async event => {
        event.preventDefault();
        const submit = form.querySelector('[type="submit"]');
        if (submit.disabled) return;
        submit.disabled = true;
        status.textContent = 'Đang lưu…';
        const fields = new FormData(form);
        try {
            const { message, meta, data } = await fetchJson(form.action, {
                method: fields.get('_method') || 'POST',
                body: { so_sao: fields.get('so_sao'), noi_dung: fields.get('noi_dung') },
            });
            rating.textContent = '★ ' + Number(meta.rating).toFixed(1) + '/5 (' + meta.count + ' đánh giá)';
            status.textContent = message;
            const existing = document.querySelector('[data-review-id="' + Number(data.id) + '"]');
            if (existing) {
                existing.querySelector('[data-stars]').textContent = '★'.repeat(data.so_sao) + '☆'.repeat(5 - data.so_sao);
                existing.querySelector('[data-comment]').textContent = data.noi_dung ?? '';
            } else {
                // Reload the canonical server page for the new edit form and pagination.
                window.location.assign(window.location.pathname);
            }
        } catch (error) {
            status.textContent = Object.values(error.errors || {}).flat().join(' ') || error.message;
        } finally {
            submit.disabled = false;
        }
    });
}
