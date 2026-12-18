@props(['product'])

<div {{ $attributes->merge(['class' => 'price']) }} aria-live="polite">
    @if ($product->hasSpecial())
        <span class="price-new" x-text="format(shownSpecial)">{{ App\Support\Price::format($product->displayPrice()) }}</span>
        <span class="price-old" x-text="format(tradeIn ? {{ $product->displayPrice() }} : {{ (float) $product->price }})">{{ App\Support\Price::format((float) $product->price) }}</span>
    @else
        <span x-text="format(shownPrice)">{{ App\Support\Price::format($product->displayPrice()) }}</span>
        <span class="price-old" x-show="tradeIn" x-cloak>{{ App\Support\Price::format($product->displayPrice()) }}</span>
    @endif
</div>
