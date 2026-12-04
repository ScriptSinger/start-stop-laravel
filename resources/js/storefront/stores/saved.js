/*
 * Закладки и сравнение без перезагрузки (wishlist / compare и uniChangeBtn темы):
 * кнопки с formaction на /wishlist/… и /compare-products/…. Товар в списке —
 * кнопка отмечена («В закладках»), повторное нажатие убирает его из списка.
 */
import Alpine from 'alpinejs';
import { postJson } from '../utils';

let savedQueue = Promise.resolve();

export default {
    wishlist: 0,
    compare: 0,
    ids: {wishlist: [], compare: []},
    pending: {},

    init() {
        const data = document.querySelector('[data-saved-counts]')?.dataset ?? {};

        this.wishlist = Number(data.wishlist ?? 0);
        this.compare = Number(data.compare ?? 0);
        this.ids = {
            wishlist: JSON.parse(data.wishlistIds || '[]'),
            compare: JSON.parse(data.compareIds || '[]'),
        };
    },

    has(list, productId) {
        return this.ids[list].includes(productId);
    },

    isPending(list, productId) {
        return Boolean(this.pending[`${list}:${productId}`]);
    },

    async toggle(list, productId, button) {
        const key = `${list}:${productId}`;
        if (this.pending[key]) return;
        this.pending[key] = true;

        const operation = savedQueue.then(async () => {
            const removing = this.has(list, productId);
            const body = removing ? {_method: 'DELETE'} : {};
            return postJson(button.getAttribute('formaction'), body);
        });
        savedQueue = operation.catch(() => {});

        try {
            const json = await operation;

            this[list] = json.count;
            this.ids[list] = json.ids;
            if (window.matchMedia('(max-width: 991px)').matches) {
                const message = `${list === 'compare' ? 'В сравнении' : 'В избранном'}: ${json.count}`;
                const data = document.querySelector('[data-saved-counts]')?.dataset ?? {};
                Alpine.store('alerts').showSnackbar(list, message, list === 'compare' ? data.compareUrl : data.wishlistUrl);
            } else {
                Alpine.store('alerts').show('success', json.message);
            }
        } catch {
            Alpine.store('alerts').show('danger', 'Не получилось. Попробуйте ещё раз.');
        } finally {
            delete this.pending[key];
        }
    },
};
