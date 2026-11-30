<div class="supplier-comparison">
    <div class="supplier-comparison__cards">
        <section class="supplier-comparison__card" aria-label="Предложение поставщика">
            <div class="supplier-comparison__eyebrow">Предложение поставщика</div>
            <div class="supplier-comparison__supplier">{{ $offer->supplier?->name ?? 'Поставщик не найден' }}</div>
            <h3 class="supplier-comparison__name">{{ $offer->name }}</h3>
            <div class="supplier-comparison__meta"><span>Код поставщика</span><strong>{{ $offer->supplier_code }}</strong></div>
            <dl class="supplier-comparison__specs">
                <div><dt>Закупочная цена</dt><dd>{{ number_format((float) $offer->cost, fmod((float) $offer->cost, 1.0) !== 0.0 ? 2 : 0, ',', ' ') }} ₽</dd></div>
                <div><dt>Остаток поставщика</dt><dd>{{ $offer->quantity === null ? 'Не указан' : $offer->quantity.' шт.' }}</dd></div>
                <div><dt>Последний прайс</dt><dd>{{ $offer->in_price ? 'В прайсе' : 'Нет в прайсе' }}</dd></div>
            </dl>
        </section>
        <div class="supplier-comparison__bridge" aria-hidden="true">→</div>
        <section class="supplier-comparison__card supplier-comparison__card--target" aria-label="Выбранный товар сайта">
            <div class="supplier-comparison__eyebrow">Товар сайта</div>
            @if ($unlink)
                <h3>{{ $offer->product?->name ?? 'ID '.$offer->product_id }}</h3>
                <p>После отвязки это предложение перестанет участвовать в расчёте доступности товара.</p>
            @else
                <div x-data="{ product: null }" @change="if ($event.target.name === 'product_id') product = $event.target.tomselect?.options[$event.target.value] ?? null">
                    {!! $select->render() !!}
                    <template x-if="product">
                        <div>
                            <h3 class="supplier-comparison__name" x-text="product.name"></h3>
                            <div class="supplier-comparison__product-meta" x-text="'ID ' + product.value + ' · ' + product.status"></div>
                            <div class="supplier-comparison__meta"><span>Текущая цена на сайте</span><strong x-text="product.price"></strong></div>
                            <dl class="supplier-comparison__specs">
                                <template x-for="[label, value] in Object.entries(product.specifications)" :key="label">
                                    <div><dt x-text="label"></dt><dd x-text="value"></dd></div>
                                </template>
                            </dl>
                        </div>
                    </template>
                </div>
            @endif
        </section>
    </div>
    <div class="supplier-comparison__current"><span>Сейчас привязано</span> <strong>{{ $offer->product?->name ?? ($offer->product_id ? 'ID '.$offer->product_id : 'Не привязан') }}</strong></div>
</div>
