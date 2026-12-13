import test from 'node:test';
import assert from 'node:assert/strict';
import { initCart } from '../resources/js/cart.js';

function fixture(t, send) {
    const previous = { document: globalThis.document, window: globalThis.window, fetch: globalThis.fetch,
        FormData: globalThis.FormData, DOMParser: globalThis.DOMParser, location: globalThis.location };
    t.after(() => Object.assign(globalThis, previous));
    const alert = { set innerHTML(_) { assert.fail('unsafe markup'); } };
    const region = {
        addEventListener: (name, handler) => { region[name] = handler; },
        setAttribute(name, value) { region[name] = value; },
        querySelector: () => alert,
        replaceChildren: (...nodes) => { region.nodes = nodes; },
    };
    globalThis.document = { querySelector: selector => selector === '#cart-region' ? region : null };
    globalThis.window = { fetch: true };
    globalThis.location = { href: 'https://example.test/gio-hang' };
    globalThis.FormData = class { constructor(form) { this.form = form; } };
    globalThis.DOMParser = class { parseFromString() { return { querySelector: () => ({ childNodes: ['updated'] }) }; } };
    const target = { matches: () => true, dataset: { api: '/api/v1/gio-hang/1' } };
    initCart(send);
    return { alert, region, submit: () => region.submit({ target, preventDefault() {} }) };
}

test('cart sends one form while busy and replaces the region after a 204', async t => {
    let calls = 0;
    const { region, submit } = fixture(t, async (url, options) => {
        calls++;
        assert.equal(url, '/api/v1/gio-hang/1');
        assert.equal(options.method, 'POST');
        assert.equal(options.body.form.dataset.api, url);
        return null;
    });
    globalThis.fetch = async () => ({ ok: true, text: async () => '<div></div>' });
    const pending = submit();
    const busy = region['aria-busy'];
    await Promise.all([pending, submit()]);
    assert.equal(calls, 1);
    assert.equal(busy, 'true');
    assert.equal(region['aria-busy'], 'false');
    assert.equal(region.inert, false);
    assert.deepEqual(region.nodes, ['updated']);
});

test('network errors are text and unlock the cart', async t => {
    const { alert, region, submit } = fixture(t, async () => { throw Error('<b>Offline</b>'); });
    await submit();
    assert.equal(alert.textContent, '<b>Offline</b>');
    assert.equal(region.inert, false);
});

test('failed refresh does not resubmit a successful mutation', async t => {
    const { alert, region, submit } = fixture(t, async () => ({ data: {} }));
    globalThis.fetch = async () => ({ ok: false });
    await submit();
    assert.match(alert.textContent, /Tải lại/);
    assert.equal(region.inert, false);
});
