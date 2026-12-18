@props(['product', 'icon' => null, 'text' => 'В корзину'])
{{-- Иконка и подпись кнопки «В корзину»: для товара в корзине — «В корзине»
     с галочкой (uniChangeBtn темы). --}}
@php($inCart = '$store.cart.has('.$product->id.')')
@if ($icon)
    <i class="fa {{ $icon }}" x-show="!{{ $inCart }}" aria-hidden="true"></i>
@else
    <img class="cart-button-icon" src="{{ Vite::asset('resources/images/icons/cart.svg') }}" width="18" height="18" alt="" x-show="!{{ $inCart }}">
@endif
<i class="fa fa-check" x-show="{{ $inCart }}" x-cloak aria-hidden="true"></i>
<span x-text="{{ $inCart }} ? 'В корзине' : @js($text)">{{ $text }}</span>
