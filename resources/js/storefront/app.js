/*
 * Витрина. Поведение темы UniShop2 старого сайта (меню, сетка категорий)
 * перенесено модулями из её common.js на чистый JS; всё остальное —
 * компоненты Alpine, окна — нативный <dialog>. jQuery и Bootstrap-JS не нужны.
 */
import Alpine from 'alpinejs';

import { uniMenuAim, uniMenuDropdownHeight, uniMenuDropdownPos, uniMenuMobileToggle, uniMenuUpd } from './theme/menu';
import { initUniModules } from './theme/modules';
import { initUniHref, scrollBreadcrumbs } from './theme/links';
import { touchSupport } from './theme/settings';
import { initShare } from './share';
import { initMetrika, initRegistrationCaptcha, initReviewsWidget, initYandexMaps, reachGoal, trackPlacedOrder } from './embeds';
import initStoreHours from './components/store-hours';

import alerts from './stores/alerts';
import cart from './stores/cart';
import saved from './stores/saved';
import modal from './stores/modal';
import garage from './stores/garage';
import search from './stores/search';

import qtySwitch from './components/qty-switch';
import checkout from './components/checkout';
import addressSuggest from './components/address-suggest';
import batteryWizard from './components/battery-wizard';
import scrollCarousel from './components/scroll-carousel';
import reviewCarousel from './components/review-carousel';
import showMore from './components/show-more';
import ajaxForm from './components/ajax-form';
import cookieNotice from './components/cookie-notice';
import livePrice from './components/live-price';
import catalogFilter from './components/catalog-filter';
import guideToc from './components/guide-toc';
import phoneMask from './phone-mask';

// Картинки из resources/images, на которые ссылаются шаблоны через Vite::asset().
import.meta.glob('../../images/**', {eager: true, query: '?url', import: 'default'});

Alpine.store('alerts', alerts);
Alpine.store('cart', cart);
Alpine.store('saved', saved);
Alpine.store('modal', modal);
Alpine.store('garage', garage);
Alpine.store('search', search);

Alpine.data('productSections', (keys, initial = keys[0]) => ({
    tab: initial,
    mobile: false,
    transitionVersion: 0,
    mediaQuery: null,
    mediaQueryListener: null,
    init() {
        const query = window.matchMedia('(max-width: 767px)');
        const sync = () => {
            this.transitionVersion++;
            this.mobile = query.matches;
            if (!this.mobile && !this.tab) this.tab = initial;
        };
        this.mediaQuery = query;
        this.mediaQueryListener = sync;
        sync();
        query.addEventListener('change', sync);
    },
    destroy() {
        this.transitionVersion++;
        this.mediaQuery?.removeEventListener('change', this.mediaQueryListener);
    },
    toggle(key, button) {
        const version = ++this.transitionVersion;
        const container = button.closest('.product-sections');
        const previous = this.tab;
        const opening = this.tab !== key;
        this.tab = opening ? key : null;

        if (!opening) return;

        this.$nextTick(async () => {
            if (this.tab !== key || version !== this.transitionVersion) return;
            const panel = previous ? container?.querySelector(`[data-section-panel="${CSS.escape(previous)}"]`) : null;
            if (panel) {
                panel.getBoundingClientRect();
                await new Promise((resolve) => requestAnimationFrame(resolve));
                await new Promise((resolve) => requestAnimationFrame(resolve));
                await Promise.allSettled(panel.getAnimations().map((animation) => animation.finished));
            }
            if (this.tab !== key || version !== this.transitionVersion || !this.mobile) return;
            const ensureVisible = () => {
                const bounds = button.getBoundingClientRect();
                const visibleTop = document.querySelector('.mobile-navigation')?.offsetHeight ?? 0;
                const bottomInset = parseFloat(getComputedStyle(container).scrollPaddingBottom) || 0;
                const visibleBottom = window.innerHeight - bottomInset;
                if (bounds.top < visibleTop || bounds.bottom > visibleBottom) {
                    window.scrollBy({
                        top: bounds.top - visibleTop - 16,
                        behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth',
                    });
                }
            };

            ensureVisible();
        });
    },
    navigate(event) {
        const index = keys.indexOf(this.tab);
        const next = {
            ArrowLeft: (index + keys.length - 1) % keys.length,
            ArrowRight: (index + 1) % keys.length,
            Home: 0,
            End: keys.length - 1,
        }[event.key];
        if (next === undefined) return;
        event.preventDefault();
        this.tab = keys[next];
        event.currentTarget.closest('.product-sections')?.querySelector(`[data-section-tab="${CSS.escape(this.tab)}"]`)?.focus();
    },
}));

Alpine.data('qtySwitch', qtySwitch);
Alpine.data('checkout', checkout);
Alpine.data('addressSuggest', addressSuggest);
Alpine.data('batteryWizard', batteryWizard);
Alpine.data('scrollCarousel', scrollCarousel);
Alpine.data('reviewCarousel', reviewCarousel);
Alpine.data('showMore', showMore);
Alpine.data('ajaxForm', ajaxForm);
Alpine.data('cookieNotice', cookieNotice);
Alpine.data('livePrice', livePrice);
Alpine.data('catalogFilter', catalogFilter);
Alpine.data('guideToc', guideToc);

// Маска телефона, как в формах старого сайта: <input type="tel" x-phone-mask>.
Alpine.directive('phone-mask', (el) => phoneMask(el));

window.Alpine = Alpine;

if (touchSupport) {
    document.body.classList.add('touch-support');
}

// Порядок — как в common.js темы.
uniMenuAim();
uniMenuMobileToggle();
uniMenuDropdownHeight();
uniMenuDropdownPos();
uniMenuUpd('header .menu2 .menu__collapse');
initUniModules();
initUniHref();
initShare();
initReviewsWidget();
initRegistrationCaptcha();
initYandexMaps();
initMetrika();
trackPlacedOrder();
initStoreHours();
if ('IntersectionObserver' in window) {
    const routeViews = new Set();
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            const location = entry.target.dataset.mapRouteView;
            if (!routeViews.has(location)) {
                routeViews.add(location);
                reachGoal('route_view', {location});
            }
            observer.unobserve(entry.target);
        });
    }, {threshold: 0.5});
    document.querySelectorAll('[data-map-route-view]').forEach((element) => observer.observe(element));
}
document.addEventListener('click', (event) => {
    const link = event.target.closest('[data-map-route]');
    if (link) {
        reachGoal('route_click', {provider: link.dataset.mapRoute, location: link.dataset.mapRouteLocation});
    }
});
scrollBreadcrumbs();

Alpine.start();
