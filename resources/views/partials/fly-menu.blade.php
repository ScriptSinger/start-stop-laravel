{{-- Дополнительное меню при прокрутке на десктопе. --}}
<div id="fly-menu" class="fly-menu" x-data="{shown: false}" @scroll.window.throttle.50ms="shown = window.scrollY > 200" :class="{show: shown}">
    <div class="container">
        <div class="row">
            <div class="fly-menu__menu hidden-xs hidden-sm">
                <button class="fly-menu__menu-btn header-menu__btn">
                    <img class="menu__header-icon hidden-xs hidden-sm" src="{{ Vite::asset('resources/images/menu/catalog.svg') }}" width="20" height="20" alt="">
                    <span class="menu__header-title">Каталог</span>
                </button>
                <div class="container fly-menu__dropdown">
                    <div class="menu-wrapper new">
                        <nav class="menu menu1 new">
                            <ul class="menu__collapse main-menu__collapse">
                                @include('partials.category-menu-items')
                            </ul>
                        </nav>
                    </div>
                </div>
            </div>
            <div class="fly-menu__search hidden-xs hidden-sm">@include('partials.search-form')</div>
            <a class="btn btn-primary header-pick fly-menu__pick hidden-xs hidden-sm" href="{{ route('car-landing.index') }}"><img src="{{ Vite::asset('resources/images/icons/pick.svg') }}" alt="" width="28" height="28">Подбор по авто</a>
            <div class="fly-menu__phone uni-href hidden-xs hidden-sm" data-href="tel:+{{ preg_replace('/\D/', '', config('shop.phone')) }}">{{ config('shop.phone') }}</div>

            <div class="fly-menu__block fly-menu__cart">
                <i class="fly-menu__icon fly-menu__icon-cart fa fa-shopping-bag" @click="$store.cart.open()"></i>
                <span class="fly-menu__cart-total fly-menu__total" x-text="$store.cart.count">{{ $cartCount }}</span>
            </div>
        </div>
    </div>
</div>
