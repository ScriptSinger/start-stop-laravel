@extends('layouts.app')

@push('page-styles')
    @vite('resources/css/storefront/pages/product.css')
@endpush

{{-- Цена в превью ссылки (Open Graph product): у SEOTools для product:* метода нет. --}}
@php($hasPrice = $product->isVisibleOnStorefront())
@push('page-meta')
    @if ($hasPrice)
        <meta property="product:price:amount" content="{{ number_format($product->displayPrice(), 2, '.', '') }}">
        <meta property="product:price:currency" content="RUB">
    @endif
    @if ($product->image)
        {{-- Главное фото — самый крупный элемент страницы: грузим его раньше стилей и скриптов. --}}
        <link rel="preload" as="image" href="{{ App\Services\Catalog\ProductMedia::url($product->image) }}" fetchpriority="high">
    @endif
@endpush

{{-- Разметка — 1:1 с product/product.twig темы UniShop2 старого сайта. --}}
@php($category = $product->categories->first())
@php($image = App\Services\Catalog\ProductMedia::url($product->image ?: 'no_image.png'))
@php($heading = $product->heading ?: $product->name)
@php([$availabilityText, $availabilityClass] = match (true) {
    $product->quantity > 0 => ['В наличии', 't-5'],
    $product->isAvailableOnOrder() => [($onOrderDate = $product->onOrderDate()) ? 'Под заказ, ожидаем '.\App\Services\Supplier\SupplierDelivery::format($onOrderDate) : 'Под заказ', 't-2'],
    default => ['Нет в наличии', 't-1'],
})

@section('content')
    <div class="container">
        <div class="breadcrumb-h1">
            <ul class="breadcrumb mobile">
                <li><a href="{{ route('home') }}"><i class="fa fa-home"></i></a></li>
                @if ($category)
                    <li><a href="{{ route('category.show', $category) }}">{{ $category->name }}</a></li>
                    @if ($manufacturerUrl)
                        <li><a href="{{ $manufacturerUrl }}">{{ $product->manufacturer->name }}</a></li>
                    @endif
                @endif
            </ul>
            <h1>{{ $heading }}</h1>
        </div>

        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        <div class="row">
            <div id="content" class="col-sm-12">
                <div id="product" class="uni-wrapper">
                    <div class="row">
                        <div class="product-page col-sm-12 col-md-12">
                            <div class="row">
                                <div class="product-page__image col-sm-6" x-data="{image: @js($image)}">
                                    <div class="product-page__image-main">
                                        @if ($hasPrice && ($product->hasSpecial() || $product->hasTradeIn() || $product->is_pickup_only))
                                            <div class="sticker">
                                                @if ($product->hasSpecial())
                                                    <div class="sticker__item special">Ваша скидка: {{ App\Support\Price::format($product->specialDiscount()) }}</div>
                                                @endif
                                                @if ($product->hasTradeIn())
                                                    <div class="sticker__item ean">Трейд-ин {{ App\Support\Price::format($product->tradeInDiscount()) }}</div>
                                                @endif
                                                @if ($product->is_pickup_only)
                                                    <div class="sticker__item jan">Только самовывоз</div>
                                                @endif
                                            </div>
                                        @endif
                                        <div class="product-page__image-main-carousel">
                                            <button type="button" class="product-image-zoom" aria-label="Увеличить фотографию товара" @click="$refs.photoDialog.showModal()">
                                                <img src="{{ $image }}" :src="image" alt="{{ $heading }}" title="Увеличить фотографию" width="500" height="400" fetchpriority="high" class="product-page__image-main-img img-responsive" />
                                            </button>
                                            <dialog x-ref="photoDialog" class="product-image-dialog" aria-label="Фотография товара" @click.self="$el.close()">
                                                <button type="button" class="product-image-dialog__close" aria-label="Закрыть фотографию" @click="$refs.photoDialog.close()">&times;</button>
                                                <img :src="image" alt="{{ $heading }}" class="product-image-dialog__image" />
                                            </dialog>
                                        </div>
                                        @if ($hasPrice)
                                            <form method="post" class="product-page__image-actions">
                                                @csrf
                                                <button type="submit" class="product-page__image-action wishlist" title="В закладки" aria-label="В закладки" formaction="{{ route('wishlist.store', $product) }}" :class="{active: $store.saved.has('wishlist', {{ $product->id }})}" :title="$store.saved.has('wishlist', {{ $product->id }}) ? 'В закладках' : 'В закладки'" :aria-label="$store.saved.has('wishlist', {{ $product->id }}) ? 'Убрать из закладок' : 'В закладки'" :aria-pressed="$store.saved.has('wishlist', {{ $product->id }})" @click.prevent="$store.saved.toggle('wishlist', {{ $product->id }}, $el)"><i class="far fa-heart" aria-hidden="true"></i></button>
                                                <button type="submit" class="product-page__image-action compare" title="В сравнение" aria-label="В сравнение" formaction="{{ route('compare.store', $product) }}" :class="{active: $store.saved.has('compare', {{ $product->id }})}" :title="$store.saved.has('compare', {{ $product->id }}) ? 'В сравнении' : 'В сравнение'" :aria-label="$store.saved.has('compare', {{ $product->id }}) ? 'Убрать из сравнения' : 'В сравнение'" :aria-pressed="$store.saved.has('compare', {{ $product->id }})" @click.prevent="$store.saved.toggle('compare', {{ $product->id }}, $el)"><i class="fas fa-align-right" aria-hidden="true"></i></button>
                                            </form>
                                        @endif
                                    </div>
                                    @if ($product->images->isNotEmpty())
                                        <div class="product-page__image-addit">
                                            @foreach ([$product->image, ...$product->images->pluck('path')] as $path)
                                                @if ($path)
                                                    @php($url = App\Services\Catalog\ProductMedia::url($path))
                                                    <img src="{{ $url }}" alt="{{ $heading }}" class="product-page__image-addit-img img-responsive" width="74" height="74" loading="lazy" @click="image = @js($url)" />
                                                @endif
                                            @endforeach
                                        </div>
                                    @endif
                                </div>

                                {{-- livePrice: трейд-ин и количество пересчитывают цену с анимацией, как в теме. --}}
                                <div class="product-block col-sm-6" x-data="livePrice({price: {{ $product->hasSpecial() ? (float) $product->price : $product->displayPrice() }}, special: {{ $product->hasSpecial() ? $product->displayPrice() : 'null' }}, tradeInDiscount: {{ $product->tradeInDiscount() }}})" @quantity-changed="quantity = $event.detail">
                                    <div class="product-data">
                                        @if ($product->code)
                                            <div class="product-data__item"><div class="product-data__item-div">Код товара:</div> {{ $product->code }}</div>
                                        @endif
                                        @if ($product->manufacturer)
                                            <div class="product-data__item"><div class="product-data__item-div">Производитель:</div> @if ($manufacturerUrl)<a href="{{ $manufacturerUrl }}" class="product-data__manufacturer">{{ $product->manufacturer->name }}</a>@else{{ $product->manufacturer->name }}@endif</div>
                                        @endif
                                    </div>

                                    <div class="qty-indicator" data-text="Наличие:">
                                        <div class="qty-indicator__text {{ $availabilityClass }}"> {{ $availabilityText }} </div>
                                    </div>

                                    @if (! $product->is_pickup_only)
                                        <div class="product-page__delivery-summary">
                                            <span><i class="fas fa-shipping-fast" aria-hidden="true"></i> Бесплатная доставка в большинство районов Уфы</span>
                                            <span><i class="fas fa-wallet" aria-hidden="true"></i> Оплата при получении</span>
                                        </div>
                                    @endif

                                    @if ($hasPrice)
                                        <div class="product-page__price price">
                                            @if ($product->hasSpecial())
                                                <span class="price-old" x-text="format(shownPrice)">{{ App\Support\Price::format((float) $product->price) }}</span><span class="price-new" x-text="format(shownSpecial)">{{ App\Support\Price::format($product->displayPrice()) }}</span>
                                            @else
                                                <span x-text="format(shownPrice)">{{ App\Support\Price::format($product->displayPrice()) }}</span>
                                            @endif
                                        </div>

                                        <form method="post" action="{{ route('cart.store', $product) }}" id="product-cart-form" @submit.prevent="$store.cart.add($el)">
                                            @csrf
                                            @if ($product->canBeOrdered())
                                                @if ($product->hasTradeIn())
                                                    <div class="product-page__option option row">
                                                        <div class="option__group col-xs-12">
                                                            <label class="option__group-name">Выберите:</label>
                                                            <div>
                                                                <label class="option__item" title="- {{ App\Support\Price::format($product->tradeInDiscount()) }}">
                                                                    <input type="checkbox" name="trade_in" value="1" x-model="tradeIn" />
                                                                    <span class="option__name"><i class="fa fa-recycle fa-fw"></i> <span class="option__tit">Трейд-ин</span> <span class="option__val"> {{ App\Support\Price::format($product->priceFor(true)) }} </span></span>
                                                                </label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endif

                                                <div class="product-page__cart">
                                                    <div class="qty-switch" x-data="qtySwitch({max: {{ \App\Services\Cart\Cart::MAX_QUANTITY }}})">
                                                        <input type="text" name="quantity" value="1" :value="value" @change="set($event.target.value)" class="qty-switch__input form-control" aria-label="Количество" inputmode="numeric" />
                                                        <div>
                                                            <i class="qty-switch__btn fa fa-plus" @click="step(1)"></i>
                                                            <i class="qty-switch__btn fa fa-minus" @click="step(-1)"></i>
                                                        </div>
                                                    </div>
                                                    <button type="submit" class="product-page__add-to-cart add_to_cart btn btn-xl" :class="{in_cart: $store.cart.has({{ $product->id }})}">
                                                        @if ($product->isAvailableOnOrder())
                                                            <x-cart-button-label :product="$product" icon="fa-truck" text="Заказать" />
                                                        @else
                                                            <x-cart-button-label :product="$product" />
                                                        @endif
                                                    </button>
                                                    <a href="{{ route('quick-order.create', $product) }}" class="product-page__quick-order quick-order btn btn-lg btn-xl" title="Быстрый заказ" aria-label="Быстрый заказ" @click.prevent="$store.modal.open($el.href, 'Быстрый заказ')"><i class="far fa-paper-plane"></i><span>Быстрый заказ</span></a>
                                                </div>
                                            @else
                                                <x-delivery-inquiry :product="$product" />
                                            @endif
                                        </form>
                                    @else
                                        <p class="product-page__price">Цена временно недоступна</p>
                                        @if ($similarProducts->isNotEmpty())
                                            <a href="#similar-products">Посмотреть аналоги</a>
                                        @elseif ($category?->status)
                                            <a href="{{ route('category.show', $category) }}">Перейти в категорию</a>
                                        @endif
                                    @endif

                                    @if (($shortSpecifications = $specifications->take(6))->isNotEmpty())
                                        <div class="product-page__short-attribute product-data">
                                            @foreach ($specificationGroups->take(6) as $name => $values)
                                                <div class="product-data__item"><div class="product-data__item-div"><x-spec-name :attribute="$values->first()->attribute" /></div><div class="product-data__item-div"><span><x-spec-values :values="$values" /></span></div></div>
                                                @if ($caseType && $name === $caseTypeAfter)
                                                    <x-case-type-row :code="$caseType" />
                                                @endif
                                            @endforeach
                                            @if ($caseType && $caseTypeAfter === false)
                                                <x-case-type-row :code="$caseType" />
                                            @endif
                                        </div>
                                        <a class="product-page__more-attr" href="#tab-specification" @click.prevent="$showTab('specification')">Все характеристики</a>
                                    @endif

                                    <div class="product-page__share">
                                        <div id="goodshare" role="group" aria-label="Поделиться">
                                            <span class="product-page__share-label">Поделиться:</span>
                                            <button type="button" class="vkontakte" data-social="vkontakte" title="ВКонтакте" aria-label="Поделиться во ВКонтакте"></button>
                                            <button type="button" class="telegram" data-social="telegram" title="Telegram" aria-label="Поделиться в Telegram"></button>
                                            <button type="button" class="whatsapp" data-social="whatsapp" title="WhatsApp" aria-label="Поделиться в WhatsApp"></button>
                                            <button type="button" class="copy" data-social="copy" title="Копировать ссылку" aria-label="Копировать ссылку"><i class="far fa-copy"></i></button>
                                            <button type="button" class="share-native" data-social="native" aria-label="Поделиться"><i class="fas fa-share-alt"></i>Поделиться</button>
                                            <span class="product-page__share-status" role="status" aria-live="polite" data-share-status></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="product-page__tabs-gap hidden-xs hidden-sm"></div>
                    @php($sections = array_filter([
                            'specification' => $specifications->isNotEmpty() ? 'Характеристики' : null,
                            'description' => $product->hasDescription() ? 'Описание' : null,
                            'pickup' => 'Доставка и самовывоз',
                            'warranty' => 'Гарантия',
                            'question' => 'Вопрос о товаре',
                    ]))
                    <div class="product-sections" x-data="productSections(@js(array_keys($sections)))" x-on:show-tab.window="tab = $event.detail">
                        <ul class="product-page-tabs nav nav-tabs" role="tablist" aria-label="Информация о товаре" @keydown="navigate($event)">
                            @foreach ($sections as $key => $label)
                                <li role="presentation" :class="{active: tab === '{{ $key }}'}">
                                    <a id="label-{{ $key }}" href="#tab-{{ $key }}" role="tab" aria-controls="tab-{{ $key }}" :aria-selected="tab === '{{ $key }}'" :tabindex="tab === '{{ $key }}' ? 0 : -1" @click.prevent="tab = '{{ $key }}'">{{ $label }}</a>
                                </li>
                            @endforeach
                        </ul>
                        <div class="tab-content">
                            @foreach ($sections as $key => $label)
                                <button type="button" class="product-sections__toggle" id="toggle-{{ $key }}" aria-controls="tab-{{ $key }}" :aria-expanded="tab === '{{ $key }}'" @click="tab = tab === '{{ $key }}' ? null : '{{ $key }}'">
                                    {{ $label }} <i class="fas fa-chevron-down" aria-hidden="true"></i>
                                </button>
                                <div class="tab-pane" id="tab-{{ $key }}" :class="{active: tab === '{{ $key }}'}" :role="mobile ? 'region' : 'tabpanel'" :aria-labelledby="(mobile ? 'toggle-' : 'label-') + '{{ $key }}'">
                                    @if ($key === 'specification')
                                        <div class="product-data">
                                            @foreach ($specificationGroups as $name => $values)
                                                <div class="product-data__item">
                                                    <div class="product-data__item-div"><x-spec-name :attribute="$values->first()->attribute" /></div>
                                                    <div class="product-data__item-div"><span><x-spec-values :values="$values" /></span></div>
                                                </div>
                                                @if ($caseType && $name === $caseTypeAfter)
                                                    <x-case-type-row :code="$caseType" layout="tab" />
                                                @endif
                                            @endforeach
                                            @if ($caseType && $caseTypeAfter === false)
                                                <x-case-type-row :code="$caseType" layout="tab" />
                                            @endif
                                        </div>
                                    @elseif ($key === 'description')
                                        {!! $product->description !!}
                                    @elseif ($key === 'pickup')
                                        <div class="product-delivery">
                                            @include('home.contacts', ['location' => 'product_pickup', 'showMap' => false, 'title' => 'Самовывоз'])
                                            <section class="product-delivery__details" aria-labelledby="product-delivery-title">
                                                <h2 id="product-delivery-title">Доставка по Уфе</h2>
                                                @if ($product->is_pickup_only)
                                                    <p>Этот товар доступен только самовывозом из магазина.</p>
                                                @else
                                                    <ol class="product-delivery__steps">
                                                        <li><span class="product-delivery__step-icon"><i class="far fa-clock" aria-hidden="true"></i></span><div><strong>Согласуем время</strong><p>Менеджер свяжется с вами при подтверждении заказа.</p></div></li>
                                                        <li><span class="product-delivery__step-icon"><i class="fas fa-shipping-fast" aria-hidden="true"></i></span><div><strong>Привезём по адресу</strong><p>Бесплатно в большинстве районов Уфы; стоимость зависит от адреса.</p></div></li>
                                                        <li><span class="product-delivery__step-icon"><i class="fas fa-wallet" aria-hidden="true"></i></span><div><strong>Оплата при получении</strong><p>Наличными или по QR-коду курьеру.</p></div></li>
                                                    </ol>
                                                    @if ($product->canBeOrdered() && $product->hasTradeIn())
                                                        <p class="product-delivery__trade"><i class="fas fa-recycle" aria-hidden="true"></i> Сдаёте старый АКБ? Передайте его курьеру.</p>
                                                    @endif
                                                    <a href="{{ route('page.show', ['page' => 'dostavka-i-oplata']) }}">Подробнее о доставке и оплате</a>
                                                @endif
                                            </section>
                                        </div>
                                    @elseif ($key === 'warranty')
                                        <div class="product-banner product-warranty row row-flex">
                                            @foreach (config('shop.product_banners') as $banner)
                                                <div class="col-xs-12 col-sm-6">
                                                    <div class="product-banner__item">
                                                        <i class="product-banner__icon {{ $banner['icon'] }} fa-fw" aria-hidden="true"></i>
                                                        <div class="product-banner__text">
                                                            <strong class="product-banner__title">{{ $banner['title'] }}</strong>
                                                            @if (filled($banner['text'] ?? null))
                                                                <span class="product-banner__note">{{ $banner['text'] }}</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                        <a href="{{ route('product-question.create', $product) }}" @click.prevent="$store.modal.open($el.href, 'Уточнить гарантию')">Уточнить гарантию на этот товар</a>
                                    @elseif ($key === 'question')
                                        <div class="question-info">
                                            <p>Есть вопрос о товаре? Напишите — мы перезвоним и ответим.</p>
                                            <a href="{{ route('product-question.create', $product) }}" class="btn btn-sm btn-primary" @click.prevent="$store.modal.open($el.href, 'Задать вопрос')">Задать вопрос</a>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                        @if ($guide)
                            <p class="product-page__guide-note"><i class="far fa-lightbulb" aria-hidden="true"></i> Не уверены, подойдёт ли аккумулятор? <a href="{{ route('guide.show', $guide) }}">{{ $guide->title }}</a></p>
                        @endif
                    </div>
                </div>

                @if ($carLinks['models'] !== [])
                    <section class="car-landing__section product-page__fits">
                        <div class="heading">Подходит для автомобилей</div>
                        <ul class="car-landing__chips">
                            @foreach ($carLinks['models'] as $model)
                                <li><a href="{{ $model['url'] }}" class="car-landing__chip">{{ $model['name'] }}</a></li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if ($similarProducts->isNotEmpty())
                    <div id="similar-products" class="heading">Похожие товары</div>
                    <div class="uni-module similar-products scroll-carousel" x-data="scrollCarousel({items: {0: 2, 700: 3, 992: 4, 1400: 5}})">
                        <div class="uni-module__wrapper scroll-carousel__track" x-ref="track">
                            @foreach ($similarProducts as $similarProduct)
                                @include('partials.product-card', ['product' => $similarProduct])
                            @endforeach
                        </div>
                        <button type="button" class="scroll-carousel__btn scroll-carousel__btn--prev" aria-label="Назад" :disabled="!canPrev" x-show="pages > 1" x-cloak @click="prev()"><i class="fas fa-chevron-left" aria-hidden="true"></i></button>
                        <button type="button" class="scroll-carousel__btn scroll-carousel__btn--next" aria-label="Вперёд" :disabled="!canNext" x-show="pages > 1" x-cloak @click="next()"><i class="fas fa-chevron-right" aria-hidden="true"></i></button>
                        <div class="scroll-carousel__dots" x-show="pages > 1" x-cloak>
                            <template x-for="n in pages" :key="n">
                                <button type="button" class="scroll-carousel__dot" :class="{'is-active': page === n - 1}" :aria-label="'Страница ' + n" @click="go(n - 1)"></button>
                            </template>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
