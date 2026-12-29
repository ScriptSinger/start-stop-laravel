/*
 * Обе цены уже рассчитаны на сервере с учётом акции.
 * При первом показе сразу выводим выбранную цену, без анимации.
 */
const ANIMATION_MS = 100;

export default ({price, tradeInPrice = null}) => ({
    tradeIn: tradeInPrice !== null,
    quantity: 1,
    shownPrice: tradeInPrice ?? price,
    animationFrame: null,

    init() {
        this.$watch('tradeIn', () => this.update());
        this.$watch('quantity', () => this.update());
    },

    update() {
        const target = (this.tradeIn ? tradeInPrice : price) * this.quantity;
        cancelAnimationFrame(this.animationFrame);
        const from = this.shownPrice;
        const startedAt = performance.now();

        const step = (now) => {
            const progress = Math.min((now - startedAt) / ANIMATION_MS, 1);

            this.shownPrice = from + (target - from) * progress;

            if (progress < 1) {
                this.animationFrame = requestAnimationFrame(step);
            }
        };

        this.animationFrame = requestAnimationFrame(step);
    },

    /** Формат цен витрины: «21 800 ₽» (неразрывные пробелы, как App\Support\Price). */
    format(value) {
        return `${String(Math.round(value)).replace(/\B(?=(\d{3})+(?!\d))/g, '\u00a0')}\u00a0₽`;
    },
});
