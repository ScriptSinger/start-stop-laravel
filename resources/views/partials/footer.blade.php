{{-- Разметка — 1:1 с footer.twig темы UniShop2 старого сайта. --}}
@php($phoneHref = 'tel:+'.preg_replace('/\D/', '', config('shop.phone')))

<footer class="footer">
    <div class="container">
        <div class="row row-flex">
            @foreach ($footerColumns as $column)
                <div class="footer__column col-sm-6 col-md-3" x-data="{open: false}">
                    <button type="button" class="footer__column-heading footer__column-toggle" :class="{open: open}" @click="open = !open" aria-controls="footer-column-{{ $loop->iteration }}" :aria-expanded="open.toString()">
                        {{ $column->title }} <i class="fas fa-chevron-down visible-xs"></i>
                    </button>
                    <ul id="footer-column-{{ $loop->iteration }}" class="footer__column-ul footer__column-ul-{{ $loop->iteration }} collapse list-unstyled" :class="{in: open}">
                        @foreach ($column->children as $link)
                            <li class="footer__column-li"><a href="{{ $link->href() }}" title="{{ $link->title }}" class="footer__column-a">{{ $link->title }}</a></li>
                        @endforeach
                        @if ($loop->first)
                            <li class="footer__column-li"><a href="{{ route('parts') }}" class="footer__column-a">Автозапчасти</a></li>
                            @foreach ($footerGuides as $guide)
                                <li class="footer__column-li"><a href="{{ route('guide.show', $guide) }}" title="{{ $guide->title }}" class="footer__column-a">{{ $guide->title }}</a></li>
                            @endforeach
                            <li class="footer__column-li"><a href="{{ route('business') }}" class="footer__column-a">Для организаций</a></li>
                        @endif
                    </ul>
                </div>
            @endforeach

            <div class="footer__column col-sm-6 col-md-3">
                <div class="footer__column-heading footer__column-heading-addr">Наши контакты</div>
                <ul class="footer__column-ul footer__contacts list-unstyled">
                    <li class="footer__column-li footer__contacts-li">
                        <i class="footer__contacts-icon fas fa-phone-alt fa-fw"></i>
                        <a class="footer__column-a" href="{{ $phoneHref }}">{{ config('shop.phone') }}</a>
                    </li>
                    <li class="footer__column-li footer__contacts-li"><i class="footer__contacts-icon fas fa-envelope fa-fw"></i><a class="footer__column-a" href="mailto:{{ config('shop.email') }}">{{ config('shop.email') }}</a></li>
                </ul>
                <div class="footer__column-heading footer__column-heading-addr">Наш адрес</div>
                <ul class="footer__column-ul footer__contacts list-unstyled">
                    <li class="footer__column-li footer__contacts-li"><i class="footer__contacts-icon fas fa-map-marker-alt fa-fw"></i><a class="footer__column-a" href="{{ route('contact') }}">{{ config('shop.address') }}</a></li>
                    <li class="footer__column-li footer__contacts-li"><div><span>Построить маршрут</span>@include('partials.map-routes', ['location' => 'footer'])</div></li>
                    @foreach (config('shop.opening_hours') as $hours)
                        <li class="footer__column-li footer__contacts-li"><i class="footer__contacts-icon fas fa-clock fa-fw"></i><span>{{ $hours['days'] }}: {{ $hours['from'] }}–{{ $hours['to'] }}</span></li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
    <div class="footer__socials-payments">
        <div class="container">
            <div class="row">
                <div class="col-sm-12 col-md-6">
                    <div class="footer__media">
                        @foreach (config('shop.socials') as $social)
                            <a @class(['footer__social-link', 'footer__social-link--image' => ! $social['icon']]) href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $social['name'] }}" title="{{ $social['name'] }}">
                                @if ($social['icon'])<i class="{{ $social['icon'] }}" aria-hidden="true"></i>@else<img src="{{ asset('max-symbol.svg') }}" alt="" width="24" height="24">@endif
                            </a>
                        @endforeach
                    </div>
                </div>
                <div class="col-sm-12 col-md-6">
                    <div class="footer__payments-gap visible-xs visible-sm"></div>
                    <div class="footer__payments"></div>
                </div>
            </div>
        </div>
    </div>
</footer>
{{-- Кнопка «наверх» (fly-block темы; закладки, сравнение и контакты в нём
     на старом сайте были выключены). --}}
<div @class(['fly-block', 'fly-block--above-chat' => config('shop.jivo_widget_id')])>
    <button type="button" class="fly-block__item fly-block__scrollup" aria-label="Наверх" title="Наверх" x-data="{visible: false}" :class="{visible}" :tabindex="visible ? 0 : -1" @scroll.window.throttle.50ms="visible = window.scrollY > 190" @click="window.scrollTo({top: 0, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth'})">
        <i class="fa fa-chevron-up fly-block__scrollup-icon" aria-hidden="true"></i>
    </button>
</div>
