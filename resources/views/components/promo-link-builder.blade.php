<details class="box promo-link-builder" x-data="{
    address: '',
    code: '',
    result: '',
    error: '',
    copied: false,
    build() {
        this.error = '';
        this.result = '';
        this.copied = false;
        try {
            const url = new URL(this.address.trim(), window.location.origin);
            if (!this.address.trim() || url.origin !== window.location.origin || !this.code) {
                throw new Error();
            }
            url.searchParams.set('promo', this.code);
            this.result = url.href;
        } catch {
            this.error = 'Укажите адрес страницы этого сайта и выберите промокод.';
        }
    },
    async copy() {
        try {
            await navigator.clipboard.writeText(this.result);
            this.copied = true;
        } catch {
            this.error = 'Не удалось скопировать ссылку. Выделите её и скопируйте вручную.';
        }
    }
}">
    <summary class="promo-link-builder__summary">
        <span>Ссылка для рекламы</span>
        <span class="promo-link-builder__chevron" aria-hidden="true">⌄</span>
    </summary>
    <div class="promo-link-builder__body">
        <p class="promo-link-builder__hint">Добавьте промокод к адресу страницы. Рекламные метки сохранятся.</p>
        <div class="promo-link-builder__fields">
            <div class="promo-link-builder__field">
                <label for="promo-link-address">Адрес страницы</label>
                <input class="form-input" id="promo-link-address" type="text" x-model="address" @input="result = ''; copied = false; error = ''" placeholder="/category/akkumulyatori">
            </div>
            <div class="promo-link-builder__field">
                <label for="promo-link-code">Промокод</label>
                <select class="form-select" id="promo-link-code" x-model="code" @change="result = ''; copied = false; error = ''">
                    <option value="">Выберите промокод</option>
                    @foreach ($promoCodes as $promoCode)
                        <option value="{{ $promoCode->code }}">{{ $promoCode->code }} — {{ $promoCode->statusLabel() }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn btn-primary" type="button" @click="build()">Создать ссылку</button>
        </div>
        <div class="promo-link-builder__result" x-show="result" x-cloak>
            <div class="promo-link-builder__field">
                <label for="promo-link-result">Готовая ссылка</label>
                <input class="form-input" id="promo-link-result" type="text" x-model="result" readonly @focus="$el.select()">
            </div>
            <button class="btn" type="button" @click="copy()" x-text="copied ? 'Скопировано' : 'Скопировать'"></button>
            <span class="sr-only" x-show="copied" role="status">Ссылка скопирована</span>
        </div>
        <p class="promo-link-builder__error" x-show="error" x-text="error" role="alert" x-cloak></p>
    </div>
</details>
