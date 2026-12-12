function element(tag, classes, text) {
    const node = document.createElement(tag);
    node.className = classes;
    if (text !== undefined) node.textContent = text;
    return node;
}

function link(url, label, classes = '') {
    const anchor = element('a', classes, label);
    anchor.href = url;
    return anchor;
}

function productCard(book, base, formatVnd) {
    const card = element('li', 'card product-card');
    const media = element('div', 'catalog-product-media');
    if (book.hinh_anh && new URL(book.hinh_anh, base).origin === location.origin) {
        const image = element('img', 'product-image');
        image.src = book.hinh_anh;
        image.alt = 'Bìa sách ' + book.ten;
        image.loading = 'lazy';
        media.append(image);
    } else {
        const placeholder = element('div', 'product-placeholder');
        const icon = element('i', 'bi bi-book');
        icon.setAttribute('aria-hidden', 'true');
        placeholder.append(icon, element('span', 'visually-hidden', 'Chưa có ảnh bìa'));
        media.append(placeholder);
    }
    const body = element('div', 'card-body d-flex flex-column align-items-start');
    const title = element('h2', 'h6 product-title mb-2');
    title.append(link(base + '/' + encodeURIComponent(book.slug), book.ten, 'd-inline-block py-2'));
    const stock = element('span', 'badge rounded-pill catalog-stock', book.con_hang ? 'Còn hàng' : 'Hết hàng');
    if (book.con_hang) stock.classList.add('catalog-stock-available');
    const rating = book.count
        ? book.rating.toFixed(1).replace('.', ',') + '/5 (' + book.count + ' lượt đánh giá)'
        : 'Chưa có đánh giá';
    body.append(title, element('p', 'price text-break mt-auto mb-2', formatVnd(book.gia_ban)),
        stock, element('p', 'small text-muted mt-2 mb-0', rating));
    card.append(media, body);
    return card;
}

function syncKeyword(form, keyword) {
    let hidden = form.elements.namedItem('q');
    if (!hidden) {
        hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = 'q';
        form.append(hidden);
    }
    hidden.value = keyword;
    for (const anchor of form.closest('section').querySelectorAll('a')) {
        const url = new URL(anchor.href);
        if (keyword) url.searchParams.set('q', keyword);
        else url.searchParams.delete('q');
        anchor.href = url;
    }
}

export function initCatalogSearch(fetchJson, formatVnd) {
    const results = document.getElementById('catalog-results');
    const input = document.getElementById('header-search');
    if (!results || !input || !window.AbortController || !window.fetch) return;

    const status = document.getElementById('catalog-status');
    const filters = document.getElementById('catalog-sort').form;
    const search = input.form;
    let active;

    search.addEventListener('submit', async (event) => {
        event.preventDefault();
        active?.abort();
        const controller = new AbortController();
        active = controller;
        const api = new URL(results.dataset.api);
        api.search = new URLSearchParams(new FormData(search));
        status.textContent = 'Đang tìm sản phẩm…';
        results.setAttribute('aria-busy', 'true');
        try {
            const { data, links, meta } = await fetchJson(api, { signal: controller.signal });
            if (controller !== active) return;
            const page = new URL(search.action);
            page.search = new URL(links.first).search;
            page.searchParams.delete('page');
            const keyword = page.searchParams.get('q') ?? '';
            const content = document.createDocumentFragment();
            if (keyword) {
                const clear = new URL(page);
                clear.searchParams.delete('q');
                const heading = element('p', 'mb-2 text-break', 'Kết quả tìm kiếm cho “' + keyword + '”. ');
                heading.append(link(clear, 'Xóa tìm kiếm'));
                content.append(heading);
            }
            if (data.length) {
                const grid = element('ul', 'product-grid list-unstyled mb-0');
                for (const book of data) grid.append(productCard(book, search.action, formatVnd));
                content.append(grid);
                if (links.next) {
                    const next = new URL(page);
                    next.searchParams.set('page', '2');
                    const nav = element('nav', 'mt-4');
                    nav.setAttribute('aria-label', 'Phân trang sản phẩm');
                    const anchor = link(next, 'Trang sau', 'btn btn-outline-primary');
                    anchor.rel = 'next';
                    nav.append(anchor);
                    content.append(nav);
                }
            } else {
                content.append(element('h2', 'h5 mt-4', 'Không tìm thấy sản phẩm phù hợp'));
            }

            history.replaceState(history.state, '', page);
            syncKeyword(filters, keyword);
            input.value = keyword;
            input.removeAttribute('aria-invalid');
            input.removeAttribute('aria-describedby');
            document.getElementById('header-search-error')?.remove();
            filters.querySelectorAll('[aria-invalid]').forEach(field => {
                field.removeAttribute('aria-invalid');
                field.removeAttribute('aria-describedby');
                field.classList.remove('is-invalid');
            });
            filters.querySelectorAll('[id$="-error"]').forEach(error => error.remove());
            results.replaceChildren(content);
            status.textContent = meta.total + ' sản phẩm';
        } catch (error) {
            if (controller !== active) return;
            if (error.status === 422) {
                status.textContent = Object.values(error.errors).flat().join(' ') || 'Từ khóa không hợp lệ.';
                input.setAttribute('aria-invalid', 'true');
                input.setAttribute('aria-describedby', status.id);
                input.focus();
            } else {
                status.textContent = 'Không thể tải kết quả. Vui lòng thử lại.';
            }
        } finally {
            if (controller === active) results.removeAttribute('aria-busy');
        }
    });
}
