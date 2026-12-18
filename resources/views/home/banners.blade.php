{{-- Баннеры наверху главной. На старом сайте — Revolution Slider, но каждый
     слайд был одной картинкой со ссылкой: хватает карусели на scroll-snap.
     Без JavaScript она листается свайпом, с ним — ещё и сама, раз в 6 секунд. --}}
@if ($sliderBanners->isNotEmpty())
    <div class="home-slider scroll-carousel" @if ($sliderBanners->count() > 1) x-data="scrollCarousel({autoplay: 6000})" @mouseenter="paused = true" @mouseleave="paused = false" @focusin="paused = true" @focusout="paused = false" @endif>
        <div class="scroll-carousel__track" @if ($sliderBanners->count() > 1) x-ref="track" @endif>
            @foreach ($sliderBanners as $banner)
                @if ($banner === $exchangeBanner)
                    <a class="trade-offer" @if ($banner->href()) href="{{ $banner->href() }}" @endif>
                        <img src="{{ $slideUrl($banner) }}" alt="Трейд-ин при сдаче старого АКБ" class="img-responsive" width="2079" height="756" fetchpriority="high">
                        <b class="trade-offer__amount"><span>Скидка от {{ App\Support\Price::format($minimumDiscount) }}</span></b>
                    </a>
                @elseif ($banner->href())
                    <a href="{{ $banner->href() }}"><img src="{{ $slideUrl($banner) }}" alt="{{ $banner->label() }}" class="img-responsive" width="960" height="350" @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif /></a>
                @else
                    <img src="{{ $slideUrl($banner) }}" alt="{{ $banner->label() }}" class="img-responsive" width="960" height="350" @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif />
                @endif
            @endforeach
        </div>
    </div>
@endif

@foreach ($stripBanners as $banner)
    <div class="home-strip">
        @if ($banner->image === $deliveryImage && $banner->href())
            <a href="{{ $banner->href() }}" class="home-delivery">
                <img class="hidden-xs" src="{{ Vite::asset('resources/images/home/delivery.webp') }}" width="1172" height="88" alt="Бесплатная доставка по Уфе при заказе от 3 000 ₽ в большинство районов">
                <span class="visible-xs"><img src="{{ Vite::asset('resources/images/menu/delivery.svg') }}" width="24" height="24" alt="">Бесплатная доставка от 3 000 ₽ <i class="fas fa-chevron-right" aria-hidden="true"></i></span>
            </a>
        @elseif ($banner->href())
            <a href="{{ $banner->href() }}"><img src="{{ $banner->imageUrl() }}" alt="{{ $banner->label() }}" class="img-responsive" width="960" height="132" loading="lazy" /></a>
        @else
            <img src="{{ $banner->imageUrl() }}" alt="{{ $banner->label() }}" class="img-responsive" width="960" height="132" loading="lazy" />
        @endif
    </div>
@endforeach
