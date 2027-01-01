{{-- Контакты: призыв позвонить, адрес, режим работы и карта одним блоком (на главной
     и на странице «О компании»). Раньше — отдельные блоки «Обратный звонок» и «Новая карта»
     старого сайта (oc_module 60 и 46); контакты берутся из config/shop.php. --}}
<section @class(['home-contacts', 'home-contacts--light' => $light ?? false]) aria-labelledby="home-contacts-title">
    <div class="home-contacts__info">
        @if ($showEyebrow ?? true)
            <span class="section-heading__eyebrow">Контакты</span>
        @endif
        <h2 class="home-contacts__title" id="home-contacts-title">{{ $title ?? 'Как добраться до магазина' }}</h2>
        @if ($pickupOnly ?? false)
            <p>Этот товар доступен только для самовывоза.</p>
        @endif
        <ul class="home-contacts__list">
            <li><i class="fas fa-map-marker-alt fa-fw" aria-hidden="true"></i><span>{{ config('shop.address') }}</span></li>
            @if (config('shop.opening_hours'))
                <li><i class="far fa-clock fa-fw" aria-hidden="true"></i>@include('partials.store-hours', ['statusClass' => 'home-contacts__hours-status'])</li>
            @endif
        </ul>
        <p class="home-contacts__route-label">Построить маршрут</p>
        @include('partials.map-routes', ['location' => $location ?? (request()->routeIs('home') ? 'home_contacts' : 'about_contacts')])
        <div class="home-contacts__actions">
            <a class="home-contacts__link home-contacts__phone" href="tel:+{{ preg_replace('/\D/', '', config('shop.phone')) }}"><i class="fas fa-phone" aria-hidden="true"></i><span>{{ config('shop.phone') }}</span></a>
            @if ($showCallback ?? true)
                <a class="home-contacts__link" href="{{ route('callback.create') }}" @click.prevent="$store.modal.open($el.href, 'Заказать звонок')">Заказать обратный звонок</a>
            @endif
        </div>
    </div>
    {{-- Интерактивная карта через JavaScript API Яндекса. --}}
    @if ($showMap ?? true)
        <div class="home-contacts__map" data-yandex-map data-coordinates="{{ json_encode(config('shop.map_coordinates')) }}" data-map-key="{{ config('services.yandex_maps.key') }}"></div>
    @endif
</section>
