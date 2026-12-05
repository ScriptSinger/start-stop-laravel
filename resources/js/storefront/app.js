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
import { initMetrika, initReviewsWidget, initYandexMaps, reachGoal, trackPlacedOrder } from './embeds';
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
import showMore from './components/show-more';
import ajaxForm from './components/ajax-form';
import cookieNotice from './components/cookie-notice';
import flyMenu from './components/fly-menu';
import livePrice from './components/live-price';
import catalogFilter from './components/catalog-filter';
import guideToc from './components/guide-toc';
import phoneMask from './phone-mask';
import mobileChat from './components/mobile-chat';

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
    transitionCleanup: null,
    init() {
        const query = window.matchMedia('(max-width: 767px)');
        const sync = () => {
            this.mobile = query.matches;
            if (!this.mobile && !this.tab) this.tab = initial;
        };
        sync();
        query.addEventListener('change', sync);
    },
    toggle(key, button) {
        this.transitionCleanup?.();
        const previous = this.tab;
        const opening = this.tab !== key;
        this.tab = opening ? key : null;

        if (!opening) return;

        this.$nextTick(() => {
            if (this.tab !== key) return;
            const ensureVisible = () => {
                if (this.tab !== key) return;
                const bounds = button.getBoundingClientRect();
                const navigationBounds = document.querySelector('.mobile-navigation')?.getBoundingClientRect();
                const visibleBottom = navigationBounds && navigationBounds.height > 0
                    ? Math.min(window.innerHeight, navigationBounds.top)
                    : window.innerHeight;
                if (bounds.top < 0 || bounds.bottom > visibleBottom) {
                    button.scrollIntoView({block: 'start', behavior: 'instant'});
                }
            };

            ensureVisible();
            const panel = previous ? document.getElementById(`tab-${previous}`) : null;
            if (!panel || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

            const finish = (event) => {
                if (event && (event.target !== panel || event.propertyName !== 'grid-template-rows')) return;
                cleanup();
                ensureVisible();
            };
            const timer = setTimeout(finish, 400);
            const cleanup = () => {
                clearTimeout(timer);
                panel.removeEventListener('transitionend', finish);
                this.transitionCleanup = null;
            };
            this.transitionCleanup = cleanup;
            panel.addEventListener('transitionend', finish);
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
        document.getElementById('label-' + this.tab).focus();
    },
}));

Alpine.data('qtySwitch', qtySwitch);
Alpine.data('checkout', checkout);
Alpine.data('addressSuggest', addressSuggest);
Alpine.data('batteryWizard', batteryWizard);
Alpine.data('scrollCarousel', scrollCarousel);
Alpine.data('showMore', showMore);
Alpine.data('ajaxForm', ajaxForm);
Alpine.data('cookieNotice', cookieNotice);
Alpine.data('flyMenu', flyMenu);
Alpine.data('livePrice', livePrice);
Alpine.data('catalogFilter', catalogFilter);
Alpine.data('guideToc', guideToc);
Alpine.data('mobileChat', mobileChat);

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
