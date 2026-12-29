/*
 * Корзина в шапке и окно «Корзина» (cart.add / uniCartUpd темы).
 * Начальное состояние — из разметки шапки, дальше — из ответов сервера:
 * {count, products, html} (CartController::miniCart()).
 */
import Alpine from 'alpinejs';
import { trackCartAddition } from '../embeds';
import { postJson } from '../utils';

export default {
    count: 0,
    products: [],
    html: '',
    busy: false,
    syncPending: false,
    syncRequest: null,
    checkoutRows: null,
    stateUrl: '',

    init() {
        const dropdown = document.querySelector('[data-mini-cart-html]');

        this.stateUrl = dropdown?.dataset.stateUrl ?? '';
        window.addEventListener('storage', (event) => {
            if (event.key === 'storefront-cart-changed') this.syncFromServer();
        });
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') this.syncFromServer();
        });
        if (dropdown?.dataset.customer === '1') {
            window.setInterval(() => {
                if (document.visibilityState === 'visible' && !this.busy) this.syncFromServer();
            }, 30000);
        }

        this.html = dropdown?.innerHTML ?? '';
        this.count = Number(dropdown?.dataset.count ?? 0);
        this.products = JSON.parse(dropdown?.dataset.products || '[]');
    },

    has(productId) {
        return this.products.includes(productId);
    },

    setBusy(busy) {
        this.busy = busy;
        document.querySelectorAll('[data-cart-progress]').forEach((element) => {
            element.style.display = busy ? '' : 'none';
        });
    },

    open() {
        const dialog = document.getElementById('modal-cart');

        if (!dialog.open) dialog.showModal();
    },

    responseUrl(action) {
        const url = new URL(action, window.location.href);
        if (document.querySelector('[data-cart-page]')) url.searchParams.set('checkout', '1');
        return url;
    },

    add(form) {
        return this.mutate(form, true);
    },

    change(form) {
        return this.mutate(form, false);
    },

    async mutate(form, openAfterAdd) {
        if (this.busy) return;
        const body = new FormData(form);
        const url = this.responseUrl(form.action);
        this.setBusy(true);
        const controls = new Set([
            ...form.querySelectorAll('button[type="submit"]'),
            ...document.querySelectorAll('#modal-cart .header-cart__item button, #modal-cart .header-cart__item input, #unicart button, #unicart input, #confirm_checkout'),
        ]);
        controls.forEach((control) => { control.disabled = true; });
        try {
            // Finish the older read before sending the mutation.
            await this.syncRequest;
            const state = await postJson(url, body);
            this.update(state, true);
            trackCartAddition(state.added);
            if (openAfterAdd) this.open();
        } catch (error) {
            this.syncPending = true;
            this.blockCheckout();
            const previous = this.html;
            this.html = '';
            await Alpine.nextTick();
            this.html = previous;
            Alpine.store('alerts').show('danger', error.response?.status === 409
                ? 'Корзина изменилась в другой вкладке. Проверьте количество и повторите действие.'
                : 'Не удалось подтвердить изменение. Проверьте корзину перед повторной попыткой.');
        } finally {
            this.notifyOtherTabs();
            this.setBusy(false);
            controls.forEach((control) => {
                control.disabled = control.hasAttribute('data-cart-error');
            });
            if (this.syncPending) this.syncFromServer();
        }
    },

    blockCheckout() {
        const confirm = document.querySelector('#confirm_checkout');
        if (confirm) {
            confirm.dataset.cartError = '1';
            confirm.disabled = true;
        }
    },

    notifyOtherTabs() {
        try {
            localStorage.setItem('storefront-cart-changed', `${Date.now()}-${Math.random()}`);
        } catch {
            // The cart remains usable when browser storage is unavailable.
        }
    },

    async syncFromServer() {
        if (this.busy || this.syncRequest) {
            this.syncPending = true;
            return;
        }
        if (!this.stateUrl) return;

        this.syncPending = false;
        this.syncRequest = this.readState();
        try {
            await this.syncRequest;
        } finally {
            this.syncRequest = null;
            if (this.syncPending && !this.busy) this.syncFromServer();
        }
    },

    async readState() {
        try {
            const response = await fetch(this.responseUrl(this.stateUrl), {headers: {'Accept': 'application/json'}, cache: 'no-store'});
            if (!response.ok) throw new Error('Cart sync failed');
            this.update(await response.json());
        } catch {
            this.blockCheckout();
            Alpine.store('alerts').show('danger', 'Не удалось обновить корзину. Проверьте соединение и обновите страницу.');
        }
    },

    update({count, products, html, checkout}, force = false) {
        this.count = count;
        this.products = products;
        this.html = html;
        if (!checkout) return;

        const wrapper = document.querySelector('[data-checkout-wrapper]');
        if (!wrapper) {
            if (count > 0 && (!this.busy || force)) window.location.reload();
            return;
        }
        const confirm = document.querySelector('#confirm_checkout');
        if (force || checkout.rows !== this.checkoutRows || confirm.hasAttribute('data-cart-error')) {
            document.querySelector('#unicart').innerHTML = checkout.rows;
            this.checkoutRows = checkout.rows;
        }
        delete confirm.dataset.cartError;
        confirm.disabled = this.busy || count === 0;
        wrapper.style.display = count ? '' : 'none';
        document.querySelector('[data-cart-empty]').hidden = count > 0;
        document.querySelector('[data-checkout-count]').textContent = count;
        document.querySelectorAll('[data-checkout-total]').forEach((element) => { element.textContent = checkout.total; });
        document.querySelector('[data-promo-snapshot]').value = checkout.promoSnapshot;
        document.querySelector('[data-checkout-prepayment]').hidden = !checkout.requiresPrepayment;
        const savingsRow = document.querySelector('[data-checkout-savings-row]');
        savingsRow.hidden = !checkout.hasSavings;
        savingsRow.querySelector('[data-checkout-savings]').textContent = `− ${checkout.savings}`;
        window.dispatchEvent(new CustomEvent('cart-updated', {detail: {pickupOnly: checkout.pickupOnly}}));
        const warnings = [];
        if (checkout.unavailableCount > 0) warnings.push('Некоторые товары из корзины больше недоступны и не будут включены в заказ.');
        if (checkout.priceChanged) warnings.push('Цена товара изменилась. Проверьте сумму заказа перед оформлением.');
        if (warnings.length) Alpine.store('alerts').show('warning', warnings.join(' '));
    },
};
