/*
 * Сторонние виджеты, перенесённые со старого сайта: подключаются только на
 * страницах, где есть их блок.
 */

function loadScript(src, parent = document.body) {
    return new Promise((resolve, reject) => {
        const script = document.createElement('script');

        script.src = src;
        script.async = true;
        script.charset = 'utf-8';
        script.onload = resolve;
        script.onerror = reject;
        parent.appendChild(script);
    });
}

/** На странице регистрации проверяем посетителя только при отправке формы. */
export function initRegistrationCaptcha() {
    const container = document.querySelector('[data-registration-captcha]');
    if (!container) return;

    const form = document.querySelector('.account-register__form');
    const button = form.querySelector('button[type="submit"]');
    const error = form.querySelector('[data-captcha-error]');
    const tokenField = form.elements['smart-token'];
    let widget;
    let timer;

    const unlock = () => {
        clearTimeout(timer);
        button.disabled = false;
    };

    const fail = () => {
        unlock();
        error.hidden = false;
        error.textContent = 'Не удалось выполнить проверку. Обновите страницу и попробуйте ещё раз.';
    };

    window.onRegistrationCaptchaReady = () => {
        const captcha = window.smartCaptcha;
        widget = captcha.render(container, {
            sitekey: container.dataset.registrationCaptcha,
            invisible: true,
            hl: 'ru',
            callback(token) {
                if (tokenField.value) return;
                clearTimeout(timer);
                if (!token) return fail();
                if (!form.reportValidity()) {
                    unlock();
                    captcha.reset(widget);
                    return;
                }
                button.disabled = true;
                tokenField.value = token;
                form.submit();
            },
        });
        captcha.subscribe(widget, 'challenge-visible', () => clearTimeout(timer));
        captcha.subscribe(widget, 'challenge-hidden', () => {
            if (!tokenField.value) unlock();
        });
        captcha.subscribe(widget, 'network-error', fail);
        captcha.subscribe(widget, 'javascript-error', fail);
        if (button.disabled) captcha.execute(widget);
    };

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        if (button.disabled || tokenField.value) return;

        error.hidden = true;
        button.disabled = true;
        timer = setTimeout(fail, 15000);
        if (widget !== undefined) window.smartCaptcha.execute(widget);
    });

    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) return;
        tokenField.value = '';
        unlock();
        if (widget !== undefined) window.smartCaptcha.reset(widget);
    });

    loadScript('https://smartcaptcha.cloud.yandex.ru/captcha.js?render=onload&onload=onRegistrationCaptchaReady')
        .catch(fail);
}

/** Отзывы MyReviews: <iframe data-reviews-widget data-script data-uuid data-name>. */
export function initReviewsWidget() {
    const frame = document.querySelector('[data-reviews-widget]');

    if (!frame) {
        return;
    }

    const {script, uuid, name} = frame.dataset;

    loadScript(script)
        .then(() => new window.myReviews.BlockWidget({uuid, name, additionalFrame: 'none', lang: 'ru', widgetId: '0'}).init())
        .catch(() => {});
}

let mapsPromise;

function loadMaps(key) {
    if (!mapsPromise) {
        const params = new URLSearchParams({lang: 'ru_RU'});
        if (key) {
            params.set('apikey', key);
        }
        mapsPromise = loadScript(`https://api-maps.yandex.ru/2.1/?${params}`, document.head)
            .then(() => new Promise((resolve, reject) => window.ymaps.ready(() => resolve(window.ymaps), reject)));
    }
    return mapsPromise;
}

/** Карта загружается при приближении к видимой области страницы. */
export function initYandexMaps() {
    document.querySelectorAll('[data-yandex-map]').forEach((container) => {
        const mount = async () => {
            try {
                const ymaps = await loadMaps(container.dataset.mapKey);
                const coordinates = JSON.parse(container.dataset.coordinates);
                const map = new ymaps.Map(container, {
                    center: coordinates,
                    zoom: 17,
                    controls: ['zoomControl'],
                });
                map.geoObjects.add(new ymaps.Placemark(coordinates, {
                    hintContent: 'Старт-Стоп',
                }, {preset: 'islands#redIcon'}));
                map.behaviors.disable('scrollZoom');
                const resizeObserver = new ResizeObserver(() => map.container.fitToViewport());
                resizeObserver.observe(container);
            } catch {
                container.textContent = 'Карта временно недоступна. Адрес и контакты указаны рядом.';
            }
        };
        const observer = new IntersectionObserver((entries) => {
            if (entries.some((entry) => entry.isIntersecting)) {
                observer.disconnect();
                mount();
            }
        }, {rootMargin: '400px 0px'});
        observer.observe(container);
    });
}

function metrikaCounterId() {
    return Number(document.querySelector('meta[name="metrika-counter"]')?.content) || null;
}

// Ошибка стороннего счётчика не должна превращать успешную заявку в ошибку формы.
function report(action, send) {
    try {
        send();
    } catch {
        console.debug('[FIX] Metrika event unavailable', action);
    }
}

/**
 * Достижение цели Метрики (тип цели «JavaScript-событие», идентификатор — имя
 * цели). Без счётчика — локально, в тестах — ничего не делает.
 */
export function reachGoal(goal, params = {}) {
    const counterId = metrikaCounterId();

    if (counterId && typeof window.ym === 'function') {
        report(goal, () => window.ym(counterId, 'reachGoal', goal, params));
    }
}

export function trackFormGoal(goal, response) {
    if (goal && !response.metrika_server) {
        reachGoal(goal);
    }
}

function ecommerce(action, data) {
    report(action, () => (window.dataLayer = window.dataLayer || []).push({
        ecommerce: {currencyCode: 'RUB', [action]: data},
    }));
}

export function trackCartAddition(added) {
    if (added && metrikaCounterId()) {
        ecommerce('add', {products: [added]});
    }
}

/**
 * Страница «Заказ сформирован»: цель «order» и покупка для электронной
 * коммерции (<div data-metrika-purchase='{"id":…,"revenue":…,"products":[…]}'>).
 * Один раз на заказ: перезагрузка страницы не должна удваивать конверсию.
 */
export function trackPlacedOrder() {
    const element = document.querySelector('[data-metrika-purchase]');

    if (!element) {
        return;
    }

    let purchase;

    try {
        purchase = JSON.parse(element.dataset.metrikaPurchase);
    } catch {
        return;
    }

    try {
        const key = `metrika:order:${purchase.id}`;

        if (sessionStorage.getItem(key)) {
            return;
        }

        sessionStorage.setItem(key, '1');
    } catch {
        // sessionStorage недоступен (приватный режим): лучше задвоить, чем потерять заказ.
    }

    const goal = document.querySelector('meta[name="metrika-success"]')?.content === 'quick_order' ? 'quick_order' : 'order';
    reachGoal(goal, {order_price: purchase.revenue});

    ecommerce('purchase', {
        actionField: {id: String(purchase.id), revenue: purchase.revenue},
        products: purchase.products,
    });
}

/** Счётчик Яндекс.Метрики (<meta name="metrika-counter">): вебвизор, карта кликов, электронная коммерция. */
export function initMetrika() {
    const counterId = metrikaCounterId();

    if (!counterId) {
        return;
    }

    window.dataLayer = window.dataLayer || [];
    window.ym = window.ym || function () {
        (window.ym.a = window.ym.a || []).push(arguments);
    };
    window.ym.l = Date.now();

    loadScript(`https://mc.yandex.ru/metrika/tag.js?id=${counterId}`, document.head).catch(() => {});

    report('init', () => window.ym(counterId, 'init', {
        ssr: true,
        webvisor: true,
        clickmap: true,
        ecommerce: 'dataLayer',
        referrer: document.referrer,
        url: location.href,
        accurateTrackBounce: true,
        trackLinks: true,
    }));

    const success = document.querySelector('meta[name="metrika-success"]')?.content;
    if (success === 'callback' || success === 'product_question') {
        reachGoal(success);
    }

    const product = document.querySelector('[data-metrika-product]');
    if (product) {
        report('detail', () => ecommerce('detail', {products: [JSON.parse(product.dataset.metrikaProduct)]}));
    }

    let clientId = null;
    report('getClientID', () => window.ym(counterId, 'getClientID', (id) => {
        clientId = /^\d{1,32}$/.test(String(id)) ? String(id) : null;
    }));

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!clientId || !(form instanceof HTMLFormElement)
            || (!form.matches('[data-checkout]') && form.dataset.metrikaGoal !== 'quick_order')) {
            return;
        }

        let input = form.querySelector('[name="metrika_client_id"]');
        if (!input) {
            input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'metrika_client_id';
            form.appendChild(input);
        }
        input.value = clientId;
    }, true);
}
