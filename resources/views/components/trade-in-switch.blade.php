@props(['product'])

<fieldset class="trade-switch">
    <legend class="sr-only">Сдать старый АКБ</legend>
    <label>
        <input type="radio" name="trade_in" value="0" checked @change="tradeIn = false">
        <span><img src="{{ Vite::asset('resources/images/menu/battery.svg') }}" width="18" height="18" alt="">Без обмена</span>
    </label>
    <label title="Трейд-ин {{ App\Support\Price::format($product->tradeInDiscount()) }}">
        <input type="radio" name="trade_in" value="1" @change="tradeIn = true">
        <span><img src="{{ Vite::asset('resources/images/icons/exchange.svg') }}" width="20" height="20" alt="">С обменом</span>
        <span class="sr-only">Скидка {{ App\Support\Price::format($product->tradeInDiscount()) }}</span>
    </label>
</fieldset>
