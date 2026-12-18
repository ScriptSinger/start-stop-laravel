<nav class="mobile-navigation" aria-label="Основная навигация">
    <button type="button" class="mobile-navigation__item" data-mobile-menu-open aria-label="Открыть меню и каталог" aria-controls="mobile-catalog-menu" aria-expanded="false">
        <img src="{{ Vite::asset('resources/images/icons/menu.svg') }}" alt="" width="22" height="22"><span>Меню</span>
    </button>
    <a class="mobile-navigation__item" href="{{ route('compare.index') }}" @if (request()->routeIs('compare.index')) aria-current="page" @endif>
        <span class="mobile-navigation__icon"><img src="{{ Vite::asset('resources/images/icons/compare.svg') }}" alt="" width="22" height="22"><span class="mobile-navigation__count" x-show="$store.saved.compare > 0" x-cloak x-text="$store.saved.compare"></span></span><span>Сравнение</span>
    </a>
    <a class="mobile-navigation__item" href="{{ route('cart.index') }}" @if (request()->routeIs('cart.*', 'checkout.*')) aria-current="page" @endif>
        <span class="mobile-navigation__icon"><img src="{{ Vite::asset('resources/images/icons/cart.svg') }}" alt="" width="22" height="22"><span class="mobile-navigation__count" x-show="$store.cart.count > 0" x-cloak x-text="$store.cart.count"></span></span><span>Корзина</span>
    </a>
    @guest
        <a class="mobile-navigation__item" href="{{ route('login') }}" @click.prevent="$store.modal.open($el.href, 'Авторизация')"><img src="{{ Vite::asset('resources/images/icons/login.svg') }}" alt="" width="22" height="22"><span>Войти</span></a>
    @else
        <a class="mobile-navigation__item" href="{{ route('account') }}" aria-label="Личный кабинет" @if (request()->routeIs('account*')) aria-current="page" @endif><img src="{{ Vite::asset('resources/images/icons/login.svg') }}" alt="" width="22" height="22"><span>Кабинет</span></a>
    @endguest
</nav>
