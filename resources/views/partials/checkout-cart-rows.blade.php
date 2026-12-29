<div class="checkout-cart__wrapper">
    <div class="checkout-cart">
        @foreach ($lines as $line)
            @php($productUrl = route('product.show', $line->product))
            @php($originalTotal = $line->originalTotal())
            <div class="checkout-cart__item">
                <div class="checkout-cart__image">
                    <a href="{{ $productUrl }}"><img src="{{ App\Services\Catalog\ProductMedia::url($line->product->image ?: 'no_image.png') }}" alt="{{ $line->product->name }}" title="{{ $line->product->name }}" class="checkout-cart__image-img img-responsive" width="90" height="90" loading="lazy" /></a>
                </div>
                <form method="post" action="{{ route('cart.update', $line->product) }}" class="checkout-cart__item-wrapper" @submit.prevent="$store.cart.change($el)">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="expected_state" value="{{ $line->quantity }}:{{ (int) $line->tradeIn }}" />
                    <div class="checkout-cart__name">
                        <a href="{{ $productUrl }}">{{ $line->product->name }}</a>
                        @if ($line->availability() !== 'in_stock')
                            <div class="checkout-cart__option">{{ $line->availability() === 'on_order' ? 'Под заказ · предоплата' : 'Нет в наличии — уточним срок по телефону' }}</div>
                        @endif
                        @if ($line->product->is_pickup_only)
                            <div class="checkout-cart__option">Только самовывоз</div>
                        @endif
                        @if ($line->product->hasTradeIn())
                            <label class="checkout-cart__option checkout-cart__trade-in">
                                <input type="checkbox" name="trade_in" value="1" @checked($line->tradeIn) @change="$el.form.requestSubmit()" />
                                Трейд-ин: сдаю старый АКБ (−{{ App\Support\Price::format($line->product->tradeInDiscount()) }})
                            </label>
                        @endif
                    </div>
                    <div class="checkout-cart__quantity">
                        <div class="qty-switch qty-switch__cart" x-data="qtySwitch({value: {{ $line->quantity }}, max: {{ \App\Services\Cart\Cart::MAX_QUANTITY }}, autosubmit: true})">
                            <button type="button" class="qty-switch__btn fa fa-minus" aria-label="Уменьшить количество" @click="step(-1)"></button>
                            <input type="text" name="quantity" value="{{ $line->quantity }}" :value="value" @change="set($event.target.value)" class="qty-switch__input form-control" aria-label="Количество" inputmode="numeric" />
                            <button type="button" class="qty-switch__btn fa fa-plus" aria-label="Увеличить количество" @click="step(1)"></button>
                        </div>
                    </div>
                    <div class="checkout-cart__total @if ($line->product->hasTradeIn()) checkout-cart__total--trade-in @endif">
                        <span class="sr-only">Стоимость позиции</span>
                        <div class="checkout-cart__current-price">{{ App\Support\Price::format($line->total()) }}</div>
                        @if ($line->quantity > 1)
                            <div class="checkout-cart__savings">{{ App\Support\Price::format($line->unitPrice()) }} / шт.</div>
                        @endif
                        @if ($originalTotal > $line->total())
                            <del class="checkout-cart__old-price"><span class="sr-only">Цена до скидки </span>{{ App\Support\Price::format($originalTotal) }}</del>
                            <div class="checkout-cart__savings">Выгода {{ App\Support\Price::format($originalTotal - $line->total()) }}</div>
                        @endif
                    </div>
                </form>
                <form method="post" action="{{ route('cart.destroy', $line->product) }}" class="checkout-cart__remove" @submit.prevent="$store.cart.change($el)">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="expected_state" value="{{ $line->quantity }}:{{ (int) $line->tradeIn }}" />
                    <button type="submit" title="Удалить" aria-label="Удалить" class="checkout-cart__remove-btn"><i class="checkout-cart__remove-icon far fa-trash-alt"></i></button>
                </form>
            </div>
        @endforeach
    </div>
    <div class="checkout-cart__gap"></div>
</div>
