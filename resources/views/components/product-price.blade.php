@props(['product', 'tradeInPrice'])

<div {{ $attributes->merge(['class' => 'price']) }} aria-live="polite">
    <span @class(['price-new' => $product->hasSpecial()]) x-text="format(shownPrice)">{{ App\Support\Price::format($tradeInPrice ?? $product->displayPrice()) }}</span>
    @if ($product->hasSpecial())
        <span class="price-old" x-text="format(tradeIn ? {{ $product->displayPrice() }} : {{ (float) $product->price }})">{{ App\Support\Price::format($tradeInPrice !== null ? $product->displayPrice() : (float) $product->price) }}</span>
    @elseif ($tradeInPrice !== null)
        <span class="price-old" x-show="tradeIn">{{ App\Support\Price::format($product->displayPrice()) }}</span>
    @endif
</div>
