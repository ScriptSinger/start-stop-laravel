import {test} from 'node:test';
import assert from 'node:assert/strict';
import initStoreHours from '../../resources/js/storefront/components/store-hours.js';

test('store status respects Ufa time and dated schedule exceptions', (context) => {
    const RealDate = globalThis.Date;
    const originalDocument = globalThis.document;
    const originalWindow = globalThis.window;
    let instant = '2026-12-04T05:00:00Z';
    const element = {
        dataset: {open: '10:00', close: '20:00', exceptions: '{}'},
        hidden: true,
        classList: {toggle() {}},
    };
    let update;
    globalThis.Date = class extends RealDate {
        constructor(...args) { super(...(args.length ? args : [instant])); }
    };
    globalThis.document = {querySelectorAll: () => [element]};
    globalThis.window = {setInterval: (callback) => { update = callback; }};
    context.after(() => {
        globalThis.Date = RealDate;
        globalThis.document = originalDocument;
        globalThis.window = originalWindow;
    });

    initStoreHours();
    assert.equal(element.textContent, 'Открыто сейчас');
    element.dataset.hideClosed = 'true';
    instant = '2026-12-04T15:00:00Z';
    update();
    assert.equal(element.textContent, 'Закрыто сейчас');
    assert.equal(element.hidden, true);
    instant = '2026-12-04T05:00:00Z';
    update();
    assert.equal(element.hidden, false);
});

test('dated closure and shorter hours override regular hours', (context) => {
    const RealDate = globalThis.Date;
    const originalDocument = globalThis.document;
    const originalWindow = globalThis.window;
    let instant = '2026-12-04T07:00:00Z';
    const element = {
        dataset: {open: '10:00', close: '20:00', hideClosed: 'true', exceptions: JSON.stringify({
            '2026-12-04': null,
            '2027-01-01': null, '2027-01-02': null, '2027-01-03': null,
            '2026-12-05': {from: '12:00', to: '16:00'},
        })},
        hidden: true,
        classList: {toggle() {}},
    };
    let update;
    globalThis.Date = class extends RealDate {
        constructor(...args) { super(...(args.length ? args : [instant])); }
    };
    globalThis.document = {querySelectorAll: () => [element]};
    globalThis.window = {setInterval: (callback) => { update = callback; }};
    context.after(() => {
        globalThis.Date = RealDate;
        globalThis.document = originalDocument;
        globalThis.window = originalWindow;
    });

    initStoreHours();
    assert.equal(element.textContent, 'Сегодня закрыто. Откроемся 5 декабря в 12:00');
    instant = '2026-12-05T07:00:00Z';
    update();
    assert.equal(element.textContent, 'Открыто сейчас · сегодня 12:00–16:00');
    instant = '2026-12-05T11:00:00Z';
    update();
    assert.equal(element.textContent, 'Закрыто сейчас · сегодня 12:00–16:00');
    instant = '2027-01-01T07:00:00Z';
    update();
    assert.equal(element.textContent, 'Сегодня закрыто. Откроемся 4 января в 10:00');
    assert.equal(element.hidden, false);
    instant = '2027-01-04T05:00:00Z';
    update();
    assert.equal(element.textContent, 'Открыто сейчас');
});
