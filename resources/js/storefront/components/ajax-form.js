/*
 * Форма в окне (заказ звонка, быстрый заказ, вопрос о товаре, вход):
 * отправка без перезагрузки — успех показывается вместо формы (или, с
 * reload, страница обновляется — например, после входа), ошибки — под полями.
 * Формы с целью Метрики также отправляются без перезагрузки на отдельных
 * страницах; остальные формы сохраняют обычную отправку вне окна.
 */
import { reachGoal } from '../embeds';
import { postJson } from '../utils';
import Alpine from 'alpinejs';

export default ({reload = false, always = false, applied = false} = {}) => ({
    errors: {},
    message: '',
    sending: false,
    applied,

    async submit(event) {
        if (!always && !this.$el.closest('dialog') && !this.$el.dataset.metrikaGoal) {
            return;
        }

        event.preventDefault();
        if (this.sending) return;

        this.sending = true;
        this.errors = {};
        this.message = '';

        try {
            const json = await postJson(this.$el.action, new FormData(this.$el));

            if (reload) {
                location.reload();

                return;
            }

            this.message = json.message;
            if (always) {
                this.applied = true;
                await Alpine.store('cart').syncFromServer();
            }

            // Цель Метрики: data-metrika-goal на форме (callback, quick_order, product_question).
            if (this.$el.dataset.metrikaGoal) {
                reachGoal(this.$el.dataset.metrikaGoal);
            }
        } catch (error) {
            this.errors = error.data?.errors
                ?? {_form: [error.data?.message || 'Не получилось отправить. Попробуйте ещё раз или позвоните нам.']};
        } finally {
            this.sending = false;
        }
    },

    async remove(url, form) {
        if (this.sending) return;
        this.sending = true;
        this.errors = {};
        try {
            await postJson(url, {});
            form.elements.promo.value = '';
            this.message = '';
            this.applied = false;
            await Alpine.store('cart').syncFromServer();
        } catch (error) {
            this.errors = {_form: [error.data?.message || 'Не удалось удалить промокод. Попробуйте ещё раз.']};
        } finally {
            this.sending = false;
        }
    },

    error(field) {
        return this.errors[field]?.[0] ?? '';
    },
});
