<?php

// Статические контакты магазина. На старом проекте это настраивалось через
// админку (oc_setting) — в Tier 1 своей панели настроек ещё нет, так что
// пока просто константа. Если понадобится редактировать из MoonShine —
// заводить отдельный Settings-ресурс, не здесь.
return [
    'name' => 'Старт-Стоп',
    'phone' => '+7 (987) 250-00-26',
    'address' => 'г. Уфа, бульвар Тухвата Янаби, 36',
    'city' => 'Уфа',
    // Режим работы (как в Яндекс Бизнесе): текст для страницы и подвала и дни
    // в формате schema.org (Mo-Fr, Sa, Mo-Su) для микроразметки. Пусто — не показываем.
    'opening_hours' => [
        ['days' => 'Ежедневно', 'schema_days' => 'Mo-Su', 'from' => '10:00', 'to' => '20:00'],
    ],
    // Исключения по датам Уфы: 'YYYY-MM-DD' => null (закрыто) или ['from' => '10:00', 'to' => '18:00'].
    'opening_hours_exceptions' => [],
    'email' => 'mail@start-stop.su',
    'mobile_category_labels' => [
        'avtokhimiya-i-tekhnicheskie-zhidkosti' => 'Автохимия и жидкости',
    ],
    // Путь на диске public (как у фото товаров).
    'logo' => 'catalog/startstoplogofullmini.png',
    'socials' => [
        ['name' => 'ВКонтакте', 'icon' => 'fab fa-vk', 'url' => 'https://vk.com/startstop102', 'messenger' => false],
        ['name' => 'Telegram', 'icon' => 'fab fa-telegram-plane', 'url' => 'https://t.me/start_stop_102', 'messenger' => true],
        ['name' => 'WhatsApp', 'icon' => 'fab fa-whatsapp', 'url' => 'https://wa.me/79872500026', 'messenger' => true],
        ['name' => 'MAX', 'icon' => null, 'url' => 'https://max.ru/u/f9LHodD0cOKP9721_HERSKx57Pxp1rZkWfXNDKj4VqKr48PWxfmzU7G76cE', 'messenger' => true],
    ],
    'cookie_notice' => [
        'text' => 'Cookie нужны для работы сайта и аналитики.',
        'button' => 'Понятно',
        'remember_hours' => 24,
    ],
    // Плашки преимуществ на странице товара (настройки темы product.text_banner):
    // title — жирный заголовок, text — необязательное пояснение мелким шрифтом.
    'product_banners' => [
        ['icon' => 'fas fa-user-shield', 'title' => 'Гарантия на заводской брак', 'text' => 'Гарантия производителя. Выдаём заполненный гарантийный талон при покупке.'],
        ['icon' => 'fas fa-car-battery', 'title' => 'Бесплатное гарантийное обслуживание', 'text' => 'Проверка АКБ нагрузочной вилкой, диагностика генератора и подзарядка в магазине на весь срок гарантии.'],
    ],
    // Виджет отзывов MyReviews (сводка Яндекс/Авито/2ГИС) — публичный код
    // встраивания со старого сайта.
    'reviews_widget' => [
        'script' => 'https://myreviews.dev/widget/dist/index.js',
        'uuid' => '87a6a8bf-39d1-4a14-a655-87f1da7fa7ea',
        'name' => 'g1162765',
    ],
    'map_coordinates' => [54.785366, 56.123191],
    'map_profiles' => [
        'https://www.google.com/maps?cid=197645121038283176',
        'https://yandex.ru/maps/org/start_stop/164124425812/',
        'https://2gis.ru/ufa/firm/70000001081035270',
    ],

    'home_meta' => [
        'title' => 'Магазин аккумуляторов в Уфе | Старт-Стоп',
        'description' => 'Магазин аккумуляторов «Старт-Стоп» в Уфе, бульвар Тухвата Янаби, 36. Подберём АКБ по автомобилю, проверим старую батарею и рассчитаем скидку при обмене.',
    ],

    // Цвет панели браузера на телефоне (meta theme-color старого сайта).
    'theme_color' => '#c82a00',

    // Инфостраница, с условиями которой покупатель соглашается при заказе.
    'checkout_agreement_page' => 'privacy',

    // Инфостраницы, внизу которых — отзывы и карта с контактами
    // (на старом сайте эти модули стояли только в макете «О компании»).
    'pages_with_contacts' => ['about_us'],

    'chat_crm_site_key' => env('CHAT_CRM_SITE_KEY', env('APP_ENV') === 'production'
        ? '27f8dcb5-2b21-43e5-9283-c820ca4cd762'
        : null),

    // Счётчик Яндекс.Метрики. Вне production не подключается, чтобы локальные
    // и тестовые заходы не попадали в статистику (METRIKA_COUNTER_ID= отключает).
    'metrika_counter_id' => env('APP_ENV') === 'production'
        ? env('METRIKA_COUNTER_ID', '113811800')
        : env('METRIKA_COUNTER_ID'),

    // Импорт из старого проекта (import:legacy*) перезаписывает данные,
    // отредактированные в админке. На production он выключен, пока явно не
    // включить на время разового импорта при запуске сайта.
    'legacy_import_enabled' => (bool) env('LEGACY_IMPORT_ENABLED', env('APP_ENV') !== 'production'),

    // «Под заказ»: своего остатка нет, а у поставщика не меньше стольких
    // штук — показываем цену под заказ и кнопку «Заказать». В старой теме
    // порог 5 был зашит прямо в шаблон.
    'supplier_order_min_quantity' => (int) env('SHOP_SUPPLIER_ORDER_MIN_QUANTITY', 5),

    // Скидка за сдачу старого АКБ (трейд-ин): типы корпусов, диапазоны и суммы
    // хранятся в таблице trade_in_types (админка → Каталог → Трейд-ин), в конфиге их нет.
    // Страница, где таблица скидок выводится из этих типов сама (адрес /page/{slug}).
    'trade_in' => [
        'page_slug' => 'trade-in',
    ],

    // Цены на обслуживание по ёмкости хранятся в таблице service_prices (админка → Сайт →
    // Цены на обслуживание). Страница, где таблица цен выводится из них сама (/page/{slug}).
    'service_prices' => [
        'page_slug' => 'service',
    ],

    // Посадочные страницы «Аккумулятор для <модель>» (/akkumulyator-dlya/…)
    // для поиска — для всех марок из данных подбора (battery_fitments.brand),
    // кроме групп спецтехники. Адрес марки — из её названия.
    'car_landings' => [
        'popular_models' => ['hyundai/solaris', 'hyundai/creta', 'kia/rio', 'lada/granta', 'lada/vesta', 'ford/focus', 'volkswagen/polo'],
        'excluded_brands' => [
            'Автобусы', 'Автокраны', 'Бульдозеры', 'Грузовики', 'Коммунальная техника',
            'Лёгкие коммерческие', 'Погрузчики', 'Седельные тягачи',
            'Сельскохозяйственная техника', 'Строительная и дорожная техника', 'Экскаваторы',
        ],
        // Марки, модели которых выводятся ссылками на странице товара («Подходит
        // для автомобилей»): ходовые у покупателей магазина, в порядке показа.
        'popular_brands' => ['lada', 'kia', 'hyundai', 'toyota', 'renault', 'volkswagen', 'nissan', 'skoda', 'chevrolet', 'ford', 'mazda', 'mitsubishi'],
        // Как марку называть на сайте, если в данных иначе.
        'brand_names' => [
            'ВАЗ (Lada)' => 'Lada',
        ],
        // Модели без спроса (концепт-кары, прототипы), по марке из данных.
        'skip_models' => [
            'ВАЗ (Lada)' => ['XRAY concept', 'Revolution'],
        ],
    ],

    // Яндекс Карты: легковые АКБ в наличии, ходовые модели первыми.
    'feed' => [
        'category_slugs' => ['akkumulyatori'],
        'priority_product_ids' => [3243, 81, 1041, 3421, 3372, 327, 1030],
    ],

    // Индексируемые страницы «раздел + производитель» (/category/{раздел}/{бренд}).
    // Только для перечисленных разделов и только пока у производителя в разделе
    // не меньше min_products товаров; остальные фильтры остаются параметрами.
    'brand_pages' => [
        'featured' => ['akkumulyatori' => ['akom', 'zubr', 'tiumen']],
        'category_slugs' => ['akkumulyatori', 'gruzovie-akkumulyatori', 'moto-akkumulyatori', 'velo-akkumulyatori'],
        'min_products' => 3,
    ],

    // Гайд «Как выбрать аккумулятор»: на него ссылаются карточки и разделы
    // аккумуляторов (легковые, грузовые, мото и др.) — внутренняя перелинковка.
    'guides' => [
        'battery' => [
            'slug' => 'kak-vybrat-akkumulyator',
            'category_ids' => [1, 2, 3, 254, 259, 288],
        ],
    ],

    'catalog' => ['technology_attribute_id' => 18],

    // Подбор АКБ по автомобилю (battery_fitments → характеристики товаров).
    // id характеристик — это filter_id из OCFilter, импорт их сохраняет.
    'battery_fitment' => [
        // Где искать: Аккумуляторы, Грузовые аккумуляторы.
        'category_ids' => [1, 3],
        'attributes' => [
            'polarity' => 13,       // Полярность: Обратная / Прямая / Универсальная
            'capacity_range' => 20, // Ёмкость (Ah): диапазоны "55 - 65 Ah"
            'dimensions' => 16,     // Габариты: только размеры, "242 x 175 x 190" (мм — в названии характеристики) (тип корпуса — поле товара «Тип корпуса»)
            'terminals' => 19,      // Токовыводы: "Стандарт конус", "конус тонкие"…
        ],
        // Точная ёмкость товара («60 Ah»). При массовом присвоении к ней
        // добавляются диапазоны capacity_range, по которым работает подбор.
        'capacity_exact_attribute' => 15,
        // Тип клемм машины (battery_fitments.terminals) → значение «Токовыводов»
        // товара. АКБ без «Токовыводов» клеммами не ограничиваем.
        'terminal_values' => [
            'standard' => 'Стандарт конус',
            'thin' => 'конус тонкие',
            'side' => 'Боковые',
            'bolt' => 'Болт',
            'threaded' => 'Резьбовые',
        ],
        // Допуск по длине АКБ, мм (как в старом battery_filter.php).
        'length_tolerance_mm' => 2,
        // На сколько АКБ может быть выше размера из данных машины, мм.
        // Старый подбор высоту не проверял и низким отсекам (175 мм)
        // предлагал аккумуляторы высотой 190.
        'size_tolerance_mm' => 5,
        // Допуск по ширине в обе стороны, мм: шире — не влезет, уже — не
        // удержит прижимная планка (узкий B24 127 мм в отсеке D23 173 мм).
        'width_tolerance_mm' => 5,
    ],
];
