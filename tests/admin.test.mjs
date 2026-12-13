import test from 'node:test';
import assert from 'node:assert/strict';
import { initRevenueCharts, initDeleteForms } from '../resources/js/admin.js';

test('Revenue charts skip missing, malformed, empty and unsafe input', () => {
    const charts = [];
    class Chart {
        constructor(canvas, config) { charts.push([canvas, config.data]); }
    }
    const render = (...values) => initRevenueCharts({
        querySelectorAll: () => values.map(revenue => ({ dataset: { revenue } })),
    }, Chart);
    render();
    render('[]', '{', 'null', '[null]', '[{"ngay":"<script>","doanh_thu":1}]',
        '[{"thang":"2027-01","doanh_thu":"10"}]');
    assert.equal(charts.length, 0);
    render('[{"ngay":"2026-12-31","doanh_thu":0}]','[{"thang":"2027-01","doanh_thu":123}]');
    assert.equal(charts.length, 2);
    assert.deepEqual(charts[0][1].labels, ['2026-12-31']);
    assert.deepEqual(charts[1][1].datasets[0].data, [123]);
});

test('Cancel, confirm once per resource and restore from history', () => {
    const forms = ['A', 'B'].map(message => ({
        dataset: { confirmDelete: message },
        addEventListener(event, fn) { assert.equal(event, 'submit'); this.submit = fn; },
    }));
    const messages = [];
    let restore;
    initDeleteForms({ querySelectorAll: () => forms }, {
        confirm(message) { messages.push(message); return messages.length > 1; },
        addEventListener(event, fn) { assert.equal(event, 'pageshow'); restore = fn; },
    });
    const submit = i => {
        const event = new Event('submit', { cancelable: true });
        forms[i].submit(event);
        return !event.defaultPrevented;
    };
    assert.equal(submit(0), false);
    assert.equal(submit(0), true);
    assert.equal(submit(0), false);
    assert.equal(submit(1), true);
    restore();
    assert.equal(submit(0), true);
    assert.deepEqual(messages, ['A', 'A', 'B', 'A']);
});
