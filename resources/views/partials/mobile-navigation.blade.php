<nav class="mobile-navigation" aria-label="Основная навигация">
    <button type="button" class="mobile-navigation__item" data-mobile-menu-open aria-label="Открыть меню и каталог" aria-controls="mobile-catalog-menu" aria-expanded="false">
        <i class="fas fa-bars" aria-hidden="true"></i><span>Меню</span>
    </button>
    @if (config('shop.jivo_widget_id'))
        @if (request()->is('catalog/*'))
            <div class="mobile-chat-invitation" x-cloak x-show="!$store.chat.invitationDismissed && $store.chat.ready && !$store.chat.unread">
                <button type="button" class="mobile-chat-invitation__message" @click="$store.chat.dismissInvitation(); $store.chat.open()">Помочь подобрать аккумулятор? Напишите марку и модель автомобиля — подскажем подходящий вариант.</button>
                <button type="button" class="mobile-chat-invitation__close" aria-label="Закрыть приглашение" @click="$store.chat.dismissInvitation()">×</button>
            </div>
        @endif
        <button type="button" class="mobile-navigation__item" data-chat-open @click="$store.chat.open()" :disabled="$store.chat.loading" :aria-busy="$store.chat.loading" aria-label="Открыть чат с магазином" :aria-label="$store.chat.unread > 0 ? `Открыть чат с магазином, непрочитанных сообщений: ${$store.chat.unread}` : 'Открыть чат с магазином'">
            <span class="mobile-navigation__icon"><i class="fas fa-comments" aria-hidden="true"></i><span class="mobile-navigation__count" x-show="$store.chat.unread > 0" x-cloak x-text="$store.chat.unread" aria-hidden="true"></span></span><span x-text="$store.chat.loading ? 'Загрузка…' : 'Консультант'">Консультант</span>
        </button>
    @endif
    <a class="mobile-navigation__item {{ request()->routeIs('cart.*', 'checkout.*') ? 'is-active' : '' }}" href="{{ route('cart.index') }}" @if (request()->routeIs('cart.*', 'checkout.*')) aria-current="page" @endif>
        <span class="mobile-navigation__icon"><i class="fa fa-shopping-cart" aria-hidden="true"></i><span class="mobile-navigation__count" x-show="$store.cart.count > 0" x-cloak x-text="$store.cart.count"></span></span><span>Корзина</span>
    </a>
    @guest
        <a class="mobile-navigation__item" href="{{ route('login') }}" @click.prevent="$store.modal.open($el.href, 'Авторизация')"><i class="far fa-user" aria-hidden="true"></i><span>Войти</span></a>
    @else
        <a class="mobile-navigation__item {{ request()->routeIs('account*') ? 'is-active' : '' }}" href="{{ route('account') }}" aria-label="Личный кабинет" @if (request()->routeIs('account*')) aria-current="page" @endif><i class="far fa-user" aria-hidden="true"></i><span>Кабинет</span></a>
    @endguest
</nav>
