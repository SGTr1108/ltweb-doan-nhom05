export function initRevenueCharts(root, Chart) {
    for (const canvas of root.querySelectorAll('canvas[data-revenue]')) {
        let rows;
        try {
            rows = JSON.parse(canvas.dataset.revenue);
        } catch {
            continue;
        }
        if (!Array.isArray(rows) || !rows.length || !rows.every(row => {
            const label = row?.ngay ?? row?.thang;
            return typeof label === 'string' && /^\d{4}-\d{2}(-\d{2})?$/.test(label)
                && Number.isSafeInteger(row.doanh_thu) && row.doanh_thu >= 0;
        })) continue;

        new Chart(canvas, {
            type: 'bar',
            data: {
                labels: rows.map(row => row.ngay ?? row.thang),
                datasets: [{
                    label: 'Doanh thu (đ)',
                    data: rows.map(row => row.doanh_thu),
                    backgroundColor: '#165ca5',
                }],
            },
        });
    }
}

export function initDeleteForms(root, browser) {
    let pending = new WeakSet();
    browser.addEventListener('pageshow', () => { pending = new WeakSet(); });
    for (const form of root.querySelectorAll('form[data-confirm-delete]')) {
        form.addEventListener('submit', event => {
            if (event.defaultPrevented) return;
            if (pending.has(form) || !browser.confirm(form.dataset.confirmDelete)) {
                event.preventDefault();
                return;
            }
            pending.add(form);
        });
    }
}
