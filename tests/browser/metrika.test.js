import {test} from 'node:test';
import assert from 'node:assert/strict';
import {initMetrika, trackCartAddition, trackFormGoal, trackPlacedOrder, reachGoal} from '../../resources/js/storefront/embeds.js';

test('AJAX goals are only sent by the browser when the server does not own them', (context) => {
    const calls = [];
    globalThis.document = {querySelector: () => ({content: '12345'})};
    globalThis.window = {ym: (...args) => calls.push(args)};
    context.after(() => {
        delete globalThis.window;
        delete globalThis.document;
    });

    trackFormGoal('quick_order', {metrika_server: true});
    trackFormGoal('callback', {metrika_server: true});
    trackFormGoal('product_question', {metrika_server: false});
    trackFormGoal('callback', {});
    assert.deepEqual(calls, [
        [12345, 'reachGoal', 'product_question', {}],
        [12345, 'reachGoal', 'callback', {}],
    ]);
});

test('a product view and a confirmed addition each send one ecommerce action', (context) => {
    const product = {id: '23', name: 'АКБ', price: 6000};
    const elements = {
        'meta[name="metrika-counter"]': {content: '12345'},
        '[data-metrika-product]': {dataset: {metrikaProduct: JSON.stringify(product)}},
    };
    globalThis.document = {
        querySelector: key => elements[key],
        addEventListener() {},
        createElement: () => ({}),
        head: {appendChild() {}},
    };
    globalThis.window = {};
    globalThis.location = {href: 'https://example.test/catalog/akb'};
    context.after(() => {
        delete globalThis.window;
        delete globalThis.document;
        delete globalThis.location;
    });

    initMetrika();
    trackCartAddition(undefined);
    trackCartAddition({...product, price: 5500, quantity: 2});
    assert.deepEqual(window.dataLayer, [
        {ecommerce: {currencyCode: 'RUB', detail: {products: [product]}}},
        {ecommerce: {currencyCode: 'RUB', add: {products: [{...product, price: 5500, quantity: 2}]}}},
    ]);

    window.dataLayer.push = window.ym = () => { throw new Error('tracking blocked'); };
    assert.doesNotThrow(() => trackCartAddition({...product, quantity: 1}));
    assert.doesNotThrow(() => reachGoal('callback'));
});

test('a redirected quick order reports only its own goal and a single purchase', (context) => {
    const calls = [];
    const stored = new Map();
    globalThis.sessionStorage = {getItem: key => stored.get(key), setItem: (key, value) => stored.set(key, value)};
    globalThis.window = {ym: (...args) => calls.push(args)};
    globalThis.document = {querySelector: key => ({
        'meta[name="metrika-counter"]': {content: '12345'},
        'meta[name="metrika-success"]': {content: 'quick_order'},
        '[data-metrika-purchase]': {dataset: {metrikaPurchase: JSON.stringify({id: 42, revenue: 6000, products: [{id: '23'}]})}},
    })[key]};
    context.after(() => {
        delete globalThis.window;
        delete globalThis.document;
        delete globalThis.sessionStorage;
    });

    trackPlacedOrder();
    trackPlacedOrder();
    assert.deepEqual(calls, [[12345, 'reachGoal', 'quick_order', {order_price: 6000}]]);
    assert.equal(window.dataLayer.length, 1);
    assert.equal(window.dataLayer[0].ecommerce.purchase.actionField.id, '42');
});
