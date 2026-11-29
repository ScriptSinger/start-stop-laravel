<div class="supplier-comparison">
    <p class="supplier-comparison__intro">Сравните название и характеристики. Привязка изменится только после подтверждения.</p>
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
            <div class="supplier-comparison__eyebrow">{{ $isUnlink ? 'Действие' : 'Выбранный товар сайта' }}</div>
            @if ($product)
                <h3 class="supplier-comparison__name">{{ $product->name }}</h3>
                <div class="supplier-comparison__product-meta">ID {{ $product->id }} · {{ $product->status ? 'Активен' : 'Неактивен' }}</div>
                <div class="supplier-comparison__meta"><span>Текущая цена на сайте</span><strong>{{ number_format($product->displayPrice(), fmod($product->displayPrice(), 1.0) !== 0.0 ? 2 : 0, ',', ' ') }} ₽</strong></div>
                @if ($product->attributeValues->isNotEmpty())
                    <dl class="supplier-comparison__specs">
                        @foreach ($product->attributeValues as $value)
                            <div><dt>{{ $value->attribute?->name ?? 'Характеристика' }}</dt><dd>{{ $value->value }}</dd></div>
                        @endforeach
                    </dl>
                @else
                    <p class="supplier-comparison__muted">Характеристики в карточке не заполнены.</p>
                @endif
            @else
                <h3 class="supplier-comparison__name">{{ $isUnlink ? 'Отвязать товар' : 'Выбранный товар удалён' }}</h3>
                <p class="supplier-comparison__muted">{{ $isUnlink ? 'Предложение останется без привязки к товару сайта.' : 'Отмените выбор и подберите другой товар.' }}</p>
            @endif
        </section>
    </div>
    <div class="supplier-comparison__current"><span>Сейчас привязано</span> <strong>{{ $current }}</strong></div>
</div>
