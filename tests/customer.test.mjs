import assert from 'node:assert/strict';
import test from 'node:test';
import { renderQuote, initDelivery, initReviews } from '../resources/js/customer.js';

test('delivery renders markup and Unicode as text', () => {
    const target = { set innerHTML(_) { assert.fail('unsafe rendering'); } };
    renderQuote(target, { dia_chi_snapshot: '<b>Huế & Đà Nẵng</b>', phi_giao_hang: 15000,
        khoang_cach_met: 9999, het_han_luc: '2026-12-13T08:00:00Z' });
    assert.ok(target.textContent.includes('<b>Huế & Đà Nẵng</b>'));
});

test('quote discards outdated requests and renders errors without markup', async t => {
    const handlers = {};
    const button = { addEventListener: (key, fn) => { handlers[key] = fn; } };
    const output = { set innerHTML(_) { assert.fail(); } };
    const form = { ...button, dataset: { quoteUrl: '/api/v1/giao-hang/tinh-phi' },
        querySelector: selector => selector.includes('button') ? button : output };
    const original = globalThis.FormData;
    t.after(() => { globalThis.FormData = original; });
    globalThis.FormData = class { get() { return 'nhan_tai_cua_hang'; } };
    initDelivery(form, async () => { throw Error('<b>Chưa có tuyến</b>'); });
    const stale = handlers.click({ preventDefault() {} });
    handlers.input();
    await stale;
    assert.equal(output.textContent, '');
    await handlers.click({ preventDefault() {} });
    assert.equal(output.textContent, '<b>Chưa có tuyến</b>');
});

test('review form updates aggregate and escaped content from JSON', async t => {
    const original = globalThis.FormData;
    t.after(() => { globalThis.FormData = original; delete globalThis.document; });
    globalThis.FormData = class { get(key) { return { _method: 'PATCH', so_sao: '4', noi_dung: '<em>Tốt</em>' }[key]; } };
    const rating = {}, status = {}, comment = {}, stars = {}, submit = {};
    const card = { querySelector: selector => selector.includes('stars') ? stars : comment };
    globalThis.document = { querySelector: selector => selector.includes('status') ? status :
        selector.includes('rating') ? rating : card };
    let handler;
    initReviews({ querySelector: () => submit, addEventListener: (_, fn) => { handler = fn; } },
        async (_, options) => {
            assert.equal(options.method, 'PATCH');
            return { meta: { count: 2, rating: 4.5 }, message: 'OK', data: { id: 2, so_sao: 4, noi_dung: options.body.noi_dung } };
        });
    await handler({ preventDefault() {} });
    assert.equal(comment.textContent, '<em>Tốt</em>');
    assert.equal(stars.textContent, '★★★★☆');
    assert.equal(status.textContent, 'OK');
    assert.match(rating.textContent, /4\.5.*2 đánh giá/);
    assert.equal(submit.disabled, false);
});
