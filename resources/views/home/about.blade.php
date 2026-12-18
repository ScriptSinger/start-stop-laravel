{{-- Блок «О магазине» (модуль html «О нас» старого сайта, oc_module 55): текст тот же,
     разложен по смыслу — вступление, преимущества карточками, подробности ниже.
     Без JavaScript подробности показаны целиком; с ним — свёрнуты, «Читать дальше» раскрывает. --}}
<section class="home-about" aria-labelledby="home-about-title">
    <span class="section-heading__eyebrow">О магазине</span>
    <h2 class="home-about__title" id="home-about-title">Старт-Стоп | Магазин аккумуляторов в Уфе</h2>
    <p class="home-about__lead">Старт-Стоп — ваш надёжный партнёр в мире автомобильных аккумуляторов, автомасел и автотоваров. Мы предлагаем широкий ассортимент продукции, которая поможет вашему автомобилю работать на полную мощность.</p>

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
                <h3>Как купить аккумулятор в Уфе?</h3>
                <p>Вы можете купить аккумулятор в Уфе в нашем магазине или заказать его онлайн на нашем сайте. Мы осуществляем доставку по городу и области.</p>
            </div>
            <div class="home-about__topic">
                <h3>Магазин аккумуляторов в Уфе</h3>
                <p>Наш магазин аккумуляторов в Уфе предлагает широкий выбор автомобильных аккумуляторов различных марок и моделей. Здесь вы можете получить консультацию наших специалистов и выбрать оптимальный вариант для вашего автомобиля.</p>
            </div>
            <div class="home-about__topic">
                <h3>АКБ для легковых, грузовых и мото техники в Уфе</h3>
                <p>Мы предлагаем широкий ассортимент АКБ в Уфе в наличии и под заказ. Все цены и наличие есть в <a href="{{ route('category.show', 'akkumulyatori') }}">нашем каталоге</a>, а также удобный подбор по параметрам.</p>
            </div>
            <div class="home-about__topic">
                <h3>Аккумуляторы в Уфе</h3>
                <p>Если вам нужны аккумуляторы в Уфе, обратитесь в компанию Старт-Стоп. Мы поможем вам выбрать оптимальный вариант и обеспечим быструю доставку.</p>
            </div>
            <p>Для получения дополнительной информации о нашей продукции и услугах, пожалуйста, свяжитесь с нами по телефону или электронной почте. Мы всегда рады ответить на ваши вопросы и помочь вам сделать правильный выбор.</p>
        </div>
        <button type="button" class="home-about__toggle" x-cloak :aria-expanded="open.toString()" @click="open = !open">
            <span x-text="open ? 'Свернуть' : 'Читать дальше'">Читать дальше</span>
            <i class="fas fa-chevron-down" :class="{'is-open': open}" aria-hidden="true"></i>
        </button>
    </div>
</section>
