@extends('layouts.app')

@section('no_fly_menu', true)

@push('page-styles')
    @vite('resources/css/storefront/pages/cart.css')
@endpush

@use('App\Enums\DeliveryMethod')
@use('App\Enums\PaymentMethod')
@php($deliveryMethods = $isPickupOnly ? [DeliveryMethod::Pickup] : [DeliveryMethod::Pickup, DeliveryMethod::City])
@php($selectedDelivery = DeliveryMethod::tryFrom((string) old('delivery')) ?? DeliveryMethod::Pickup)
@php($selectedDelivery = in_array($selectedDelivery, $deliveryMethods, true) ? $selectedDelivery : DeliveryMethod::Pickup)
@php($selectedPayment = old('payment', PaymentMethod::Transfer->value))
@php($agreementPage = config('shop.checkout_agreement_page'))

{{-- На старом сайте корзина и оформление — одна страница (checkout/uni_checkout
     темы UniShop2): слева товары и форма, справа «Ваш заказ» с кнопкой. --}}
@section('content')
    <div class="container">
        <div class="breadcrumb-h1">
            <ul class="breadcrumb mobile">
                <li><a href="{{ route('home') }}"><i class="fa fa-home"></i></a></li>
                <li>Оформление заказа</li>
            </ul>
            <h1>Оформление заказа</h1>
        </div>

        <div id="content" data-cart-page>
            <div class="uni-wrapper">
                @if ($unavailableCount > 0)
                    <div class="alert alert-warning" role="alert" data-cart-unavailable>Некоторые товары из корзины больше недоступны и не будут включены в заказ.</div>
                @endif
                @if ($priceChanged)
                    <div class="alert alert-warning" role="alert" data-cart-price-changed>Цена товара изменилась. Проверьте сумму заказа перед оформлением.</div>
                @endif
                @if (session('status'))
                    <div class="alert alert-success">{{ session('status') }}</div>
                @endif

                <div data-cart-empty @if ($lines->isNotEmpty()) hidden @endif>
                    <div class="div-text-empty">Ваша корзина пуста!</div>
                    <a href="{{ route('home') }}" class="btn btn-lg btn-primary">Продолжить</a>
                </div>
                @if ($lines->isNotEmpty())
                    <div class="unicheckout__wrapper row" data-checkout-wrapper>
                        <div class="unicheckout__forms col-sm-12 col-md-9 col-lg-9 col-xxl-15">
                            <p class="checkout-cart-progress" style="display: none" role="status" data-cart-progress>Обновляем корзину…</p>
                            <div data-pickup-only="{{ $isPickupOnly ? '1' : '0' }}">
                                @if ($errors->any())
                                    <div class="alert alert-danger">
                                        @foreach ($errors->all() as $message)
                                            <div>{{ $message }}</div>
                                        @endforeach
                                    </div>
                                @endif

                                <div id="unicart">@include('partials.checkout-cart-rows')</div>
                            </div>

                            @guest
                                {{-- Как на старом сайте: вошедший покупатель увидит заказ в истории заказов. --}}
                                <div class="checkout-login">Уже зарегистрированы? &nbsp;<a href="{{ route('login') }}" class="checkout-login__link" @click.prevent="$store.modal.open($el.href, 'Авторизация')">Авторизоваться</a></div>
                            @endguest

                            <form method="post" action="{{ route('checkout.store') }}" id="unicheckout__form" class="unicheckout__form" novalidate data-checkout
                                  x-data="checkout({delivery: @js($selectedDelivery->value), payment: @js($selectedPayment), pickup: @js(DeliveryMethod::Pickup->value), pickupOnly: @js($isPickupOnly), cardOnlyPayments: @js(collect(PaymentMethod::cases())->reject->isAllowedFor(DeliveryMethod::City)->map->value->values())})" @cart-updated.window="updateAvailability($event.detail)"
                                  @input="clearWarning" @change="clearWarning">
                                @csrf
                                <input type="hidden" name="promo_snapshot" value="{{ $promoSnapshot }}" data-promo-snapshot>
                                <div class="unicheckout__user">
                                    <div class="heading">Контактные данные</div>
                                    <div class="user_data checkout-customer">
                                        <div class="row-flex">
                                            @foreach ([
                                                ['name', 'text', 'Ваше имя *', 'given-name'],
                                                ['lastname', 'text', 'Ваша фамилия', 'family-name'],
                                                ['phone', 'tel', 'Контактный телефон *', 'tel'],
                                                ['email', 'email', 'Ваш e-mail', 'email'],
                                            ] as [$field, $type, $placeholder, $autocomplete])
                                                <input type="{{ $type }}" name="{{ $field }}" value="{{ old($field, $contact[$field]) }}" placeholder="{{ $placeholder }}" aria-label="{{ trim($placeholder, ' *') }}" autocomplete="{{ $autocomplete }}" class="checkout-customer__input form-control @error($field) input-warning @enderror" @if ($type === 'tel') x-phone-mask @endif />
                                            @endforeach
                                        </div>
                                    </div>
                                </div>

                                <div class="unicheckout__method">
                                <div class="heading">Способ получения</div>
                                <p class="unicheckout__method-note" x-show="pickupOnly" @if (! $isPickupOnly) style="display: none" @endif><i class="fas fa-info-circle" aria-hidden="true"></i> В корзине есть товар, который можно забрать только самовывозом, поэтому доставка недоступна.</p>
                                <input type="hidden" name="delivery" value="{{ $selectedDelivery->value }}" :value="delivery" />
                                <ul class="unicheckout__pickup-nav nav nav-tabs" x-show="!pickupOnly" @if ($isPickupOnly) style="display: none" @endif>
                                    @foreach ([DeliveryMethod::Pickup, DeliveryMethod::City] as $method)
                                        <li class="{{ $method === $selectedDelivery ? 'active' : '' }}" :class="{active: delivery === @js($method->value)}" @if ($method === DeliveryMethod::City) x-show="!pickupOnly" @if ($isPickupOnly) style="display: none" @endif @endif><a href="#unicheckout-method-{{ $method->value }}" class="{{ $method === DeliveryMethod::Pickup ? 'unicheckout__pickup' : 'unicheckout__delivery' }}" data-delivery="{{ $method->value }}" @click.prevent="delivery = @js($method->value)">{{ $method === DeliveryMethod::Pickup ? 'Самовывоз' : 'Доставка' }}</a></li>
                                    @endforeach
                                </ul>
                                <div class="tab-content">
                                    <div id="unicheckout-method-pickup" class="tab-pane {{ $selectedDelivery === DeliveryMethod::Pickup ? 'active' : '' }}" :class="{active: delivery === @js(DeliveryMethod::Pickup->value)}">
                                        <div class="unicheckout__pickup-item">
                                            <ul class="pickup-facts list-unstyled">
                                                <li class="pickup-facts__item">
                                                    <i class="fas fa-store fa-fw pickup-facts__icon" aria-hidden="true"></i>
                                                    <div><div class="pickup-facts__title">Магазин «{{ config('shop.name') }}»</div>{{ config('shop.address') }}</div>
                                                </li>
                                                <li class="pickup-facts__item">
                                                    <i class="far fa-clock fa-fw pickup-facts__icon" aria-hidden="true"></i>
                                                    <div><div class="pickup-facts__title">Время работы</div>@foreach (config('shop.opening_hours') as $hours){{ $hours['days'] }}, {{ $hours['from'] }}–{{ $hours['to'] }}@if (! $loop->last)<br>@endif @endforeach</div>
                                                </li>
                                                <li class="pickup-facts__item">
                                                    <i class="fas fa-box-open fa-fw pickup-facts__icon" aria-hidden="true"></i>
                                                    <div><div class="pickup-facts__title">Срок хранения заказа</div>3 дня</div>
                                                </li>
                                            </ul>
                                            <div class="pickup-route">
                                                <p class="pickup-route__heading">Построить маршрут</p>
                                                @include('partials.map-routes', ['location' => 'checkout'])
                                            </div>
                                            <div class="unicheckout__pickup-map" data-yandex-map data-coordinates="{{ json_encode(config('shop.map_coordinates')) }}" data-map-key="{{ config('services.yandex_maps.key') }}"></div>
                                        </div>
                                    </div>
                                        <div id="unicheckout-method-city" class="tab-pane {{ $selectedDelivery === DeliveryMethod::City ? 'active' : '' }}" :class="{active: delivery === @js(DeliveryMethod::City->value)}">
                                            <div class="unicheckout__address payment-address">
                                                <div class="heading">Адрес доставки</div>
                                                @if ($addressSuggestionsEnabled)
                                                    <div class="checkout-address-new row-flex address-suggest" x-data="addressSuggest({url: @js(route('checkout.address-suggestions'))})" @click.outside="close()" @keydown.escape="close()">
                                                        <input type="text" name="address" value="{{ old('address') }}" placeholder="Ваш адрес *" aria-label="Адрес доставки" autocomplete="off" role="combobox" aria-autocomplete="list" :aria-expanded="open.toString()" x-ref="input" @input.debounce.300ms="search()" @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)" @keydown.enter="enter($event)" class="checkout-address-new__input form-control @error('address') input-warning @enderror" />
                                                        <ul class="address-suggest__list" role="listbox" x-show="open" x-cloak>
                                                            <template x-for="(item, index) in items" :key="item">
                                                                <li class="address-suggest__item" role="option" :class="{'is-active': index === active}" :aria-selected="(index === active).toString()" x-text="item" @mousedown.prevent="pick(item)"></li>
                                                            </template>
                                                        </ul>
                                                    </div>
                                                @else
                                                    <div class="checkout-address-new row-flex">
                                                        <input type="text" name="address" value="{{ old('address') }}" placeholder="Ваш адрес *" aria-label="Адрес доставки" autocomplete="street-address" class="checkout-address-new__input form-control @error('address') input-warning @enderror" />
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="unicheckout__shipping">
                                                <div class="heading">Способы доставки</div>
                                                <div class="shipping-method">
                                                    <div class="shipping-method__item radio">
                                                        <label class="shipping-method__label input">
                                                            <input type="radio" checked disabled />
                                                            <span class="shipping-method__quote">{{ DeliveryMethod::City->label() }} — стоимость зависит от района. Менеджер уточнит её при подтверждении заказа. <a class="shipping-method__link" href="{{ route('page.show', ['page' => 'dostavka-i-oplata']) }}" target="_blank" rel="noopener">Тарифы по районам</a></span>
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                </div>
                                </div>

                                <div class="unicheckout__payment">
                                    <div class="heading">Способы оплаты</div>
                                    <div class="payment-method">
                                        @foreach ([PaymentMethod::Transfer, PaymentMethod::Card, PaymentMethod::Cash] as $method)
                                            <div class="radio" :class="{disabled: !isPaymentAllowed(@js($method->value))}">
                                                <label class="input">
                                                    <input type="radio" name="payment" value="{{ $method->value }}" @checked($selectedPayment === $method->value) x-model="payment" :disabled="!isPaymentAllowed(@js($method->value))" />
                                                    <div class="payment-method__title">{{ $method->label() }}</div>
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="unicheckout__comment">
                                    <div class="heading">Комментарий</div>
                                    <textarea name="comment" rows="3" aria-label="Комментарий" class="checkout-comment form-control @error('comment') input-warning @enderror">{{ old('comment') }}</textarea>
                                </div>
                            </form>
                        </div>

                        <div class="unicheckout-sticky col-sm-12 col-md-3 col-lg-3 col-xxl-5">
                            <div class="unicheckout-sticky__wrapper">
                                <div class="unicheckout-sticky__heading">Ваш заказ</div>
                                <div class="unicheckout-sticky__total">
                                    <div class="unicheckout-sticky__total-item product-total">
                                        <div class="unicheckout-sticky__total-title">Товаров в корзине: </div>
                                        <div class="unicheckout-sticky__total-text" data-checkout-count>{{ $lines->sum('quantity') }}</div>
                                    </div>
                                    <div class="unicheckout-sticky__total-item sub_total">
                                        <div class="unicheckout-sticky__total-title">Итого</div>
                                        <div class="unicheckout-sticky__total-text" data-checkout-total>{{ App\Support\Price::format($total) }}</div>
                                    </div>
                                    <div class="unicheckout-sticky__total-item checkout-savings" data-checkout-savings-row @if ($savings <= 0) hidden @endif>
                                        <div class="unicheckout-sticky__total-title">Ваша выгода</div>
                                        <div class="unicheckout-sticky__total-text" data-checkout-savings>− {{ App\Support\Price::format($savings) }}</div>
                                    </div>
                                    <div class="unicheckout-sticky__total-item total">
                                        <div class="unicheckout-sticky__total-title">Всего</div>
                                        <div class="unicheckout-sticky__total-text" data-checkout-total>{{ App\Support\Price::format($total) }}</div>
                                    </div>
                                </div>
                                <details class="checkout-promo" @if (session('storefront_promo') || session('promo_status') || $errors->has('promo')) open @endif>
                                    <summary>Применить промокод <span class="checkout-promo__chevron" aria-hidden="true"></span></summary>
                                    <form method="post" action="{{ route('cart.promo') }}" class="checkout-promo__form" x-data="ajaxForm({always: true, applied: @js((bool) session('storefront_promo'))})" @submit="submit">
                                        @csrf
                                        <label for="checkout-promo-code" class="sr-only">Введите промокод</label>
                                        <div class="checkout-promo__input-wrap">
                                            <input id="checkout-promo-code" name="promo" class="form-control" type="text" maxlength="100" required placeholder="Введите промокод" value="{{ old('promo', session('storefront_promo')) }}" :readonly="applied">
                                            <button class="checkout-promo__remove" type="submit" formaction="{{ route('cart.promo.remove') }}" formnovalidate x-show="applied" x-cloak @click.prevent="remove($el.formAction, $el.form)" :disabled="sending" aria-label="Убрать промокод">×</button>
                                        </div>
                                        <button class="checkout-promo__submit btn" type="submit" x-show="!applied" :disabled="sending">Применить</button>
                                    <p class="checkout-promo__error" x-show="error('promo') || error('_form')" x-text="error('promo') || error('_form')" role="alert" x-cloak></p>
                                    <p class="checkout-promo__message" x-show="message" x-text="message" role="status" x-cloak></p>
                                    @error('promo') <p class="checkout-promo__error" x-show="!message && !Object.keys(errors).length" role="alert">{{ $message }}</p> @enderror
                                    @if (session('promo_status'))
                                        <p class="checkout-promo__message" x-show="applied && !message && !Object.keys(errors).length" role="status">{{ session('promo_status') }}</p>
                                    @elseif (session('storefront_promo'))
                                        <p class="checkout-promo__message" x-show="applied && !message && !Object.keys(errors).length">Промокод применён</p>
                                    @endif
                                    </form>
                                </details>
                                <div class="unicheckout-sticky__confirm">
                                    <div data-checkout-prepayment aria-live="polite" @if (! $requiresPrepayment) hidden @endif>
                                        <x-prepayment-notice />
                                    </div>
                                    <div class="unicheckout-sticky__confirm-agree">
                                        <label class="input @error('agree') text-danger @enderror"><input type="checkbox" name="agree" value="1" form="unicheckout__form" @checked(old('agree')) class="unicheckout-sticky__confirm-input" />Я прочитал(-а) <a href="{{ route('page.show', $agreementPage) }}" target="_blank"><b>Политика безопасности</b></a> и согласен(-на) с условиями</label>
                                    </div>
                                    <button type="submit" form="unicheckout__form" id="confirm_checkout" class="unicheckout-sticky__confirm-btn btn btn-xl btn-block btn-primary">Оформить заказ</button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
