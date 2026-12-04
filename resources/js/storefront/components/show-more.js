/*
 * «Показать еще» под списком товаров (showmore-ajaxpagination.js темы):
 * следующая страница дописывается к текущей, адрес меняется на неё.
 * Разметка — partials/product-grid.blade.php.
 */
export default (nextUrl, nextCount, total) => ({
    nextUrl,
    loading: false,
    nextCount,
    total,

    get moreLabel() {
        const count = this.nextCount;
        const ending = count % 100 >= 11 && count % 100 <= 14 ? 'товаров' : (count % 10 === 1 ? 'товар' : (count % 10 >= 2 && count % 10 <= 4 ? 'товара' : 'товаров'));
        return `Показать ещё ${count} ${ending}`;
    },

    async load() {
        if (!this.nextUrl || this.loading) {
            return;
        }

        const url = this.nextUrl;
        this.loading = true;

        try {
            const html = await (await fetch(url)).text();
            const page = new DOMParser().parseFromString(html, 'text/html');
            const grid = page.querySelector('[data-product-grid]');

            this.$refs.products.insertAdjacentHTML('beforeend', grid.querySelector('[x-ref=products]').innerHTML);
            this.$refs.pagination.innerHTML = grid.querySelector('[x-ref=pagination]').innerHTML;
            this.$refs.paginationText.textContent = `Показано ${this.$refs.products.children.length} из ${this.total} товаров`;
            this.nextCount = Number(grid.dataset.nextCount);
            this.nextUrl = grid.dataset.nextUrl || null;

            window.history.pushState({}, '', url);
        } finally {
            this.loading = false;
        }
    },
});
