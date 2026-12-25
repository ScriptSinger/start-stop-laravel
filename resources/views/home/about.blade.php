{{-- Без JavaScript подробности о покупке показаны целиком. --}}
<section class="home-about" aria-labelledby="home-about-title">
    <span class="section-heading__eyebrow">О магазине</span>
    <h2 class="home-about__title" id="home-about-title">Подбор и диагностика аккумуляторов</h2>
    <p class="home-about__lead">Приезжайте в «{{ config('shop.name') }}» по адресу <a href="#home-contacts-title">{{ config('shop.address') }}</a>.
        Проверим старый аккумулятор и поможем выбрать новый. В <a href="{{ route('category.show', 'akkumulyatori') }}">каталоге автомобильных аккумуляторов</a> можно заранее сравнить цены и наличие.</p>

    <h3 class="home-about__subtitle">Почему выбирают нас?</h3>
    <ul class="home-about__benefits">
        <li class="home-about__benefit">
            <img src="{{ Vite::asset('resources/images/home/assortment.svg') }}" alt="" width="40" height="40">
            <b>Широкий ассортимент</b>
            <span>У нас вы найдёте автомобильные аккумуляторы, автомасла и другие автотовары от ведущих производителей.</span>
        </li>
        <li class="home-about__benefit">
            <img src="{{ Vite::asset('resources/images/home/quality.svg') }}" alt="" width="40" height="40">
            <b>Высокое качество</b>
            <span>Мы работаем только с проверенными поставщиками, чтобы гарантировать высокое качество продукции.</span>
        </li>
        <li class="home-about__benefit">
            <img src="{{ Vite::asset('resources/images/home/price.svg') }}" alt="" width="40" height="40">
            <b>Доступные цены</b>
            <span>Мы стремимся сделать нашу продукцию доступной для широкого круга покупателей.</span>
        </li>
        <li class="home-about__benefit">
            <img src="{{ Vite::asset('resources/images/home/expert.svg') }}" alt="" width="40" height="40">
            <b>Профессиональный подход</b>
            <span>Более 8 лет опыта в сфере продаж автомобильных аккумуляторов. Наши специалисты всегда готовы помочь вам выбрать оптимальный вариант для вашего автомобиля.</span>
        </li>
        <li class="home-about__benefit">
            <img src="{{ Vite::asset('resources/images/home/warranty.svg') }}" alt="" width="40" height="40">
            <b>Гарантийное обслуживание</b>
            <span>Проверим, зарядим, обслужим ваш аккумулятор.</span>
        </li>
        <li class="home-about__benefit">
            <img src="{{ Vite::asset('resources/images/home/loyalty.svg') }}" alt="" width="40" height="40">
            <b>Бонусная программа лояльности</b>
            <span>Накапливайте бонусы и оплачивайте покупки.</span>
        </li>
    </ul>

    <div class="home-about__more" x-data="{open: false}">
        <div class="home-about__details" :class="{'is-collapsed': !open}">
            <div class="home-about__topic">
                <h3>Как выбрать подходящую батарею?</h3>
                <p>Начните с <a href="{{ route('car-landing.index') }}">подбора по автомобилю</a>. Уточните год выпуска и двигатель, затем сравните размеры корпуса и расположение клемм со старой батареей.</p>
            </div>
            <div class="home-about__topic">
                <h3>Как получить скидку при обмене?</h3>
                <p>Если сдаёте старую батарею, выберите «С обменом» в карточке товара. Сумму скидки можно проверить в <a href="{{ route('page.show', config('shop.trade_in.page_slug')) }}">таблице скидок по типу АКБ</a>.</p>
            </div>
            <div class="home-about__topic">
                <h3>Как забрать заказ?</h3>
                <p>Заберите аккумулятор в магазине или проверьте <a href="{{ route('page.show', 'dostavka-i-oplata') }}">стоимость доставки по районам Уфы</a>. Для некоторых товаров доступен только самовывоз.</p>
            </div>
        </div>
        <button type="button" class="home-about__toggle" x-cloak :aria-expanded="open.toString()" @click="open = !open">
            <span x-text="open ? 'Свернуть' : 'Читать дальше'">Читать дальше</span>
            <i class="fas fa-chevron-down" :class="{'is-open': open}" aria-hidden="true"></i>
        </button>
    </div>
</section>
