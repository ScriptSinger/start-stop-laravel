<aside id="uni-notification" class="cookie-notice" aria-label="Использование cookie"
       x-data="cookieNotice({rememberHours: {{ (int) config('shop.cookie_notice.remember_hours') }}})">
    <p class="cookie-notice__text">
        {{ config('shop.cookie_notice.text') }}
        <a href="{{ route('page.show', config('shop.checkout_agreement_page')) }}" target="_blank" rel="noopener" aria-label="Подробнее об использовании cookie">Подробнее</a>
    </p>
    <button type="button" class="cookie-notice__button" @click="accept">{{ config('shop.cookie_notice.button') }}</button>
</aside>
