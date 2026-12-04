import Alpine from 'alpinejs';

const WELCOME_DELAY_MS = 30000;
const MOBILE_PRELOAD_DELAY_MS = 5000;

export default () => ({
    loading: false,
    unread: 0,
    ready: false,
    pending: null,
    welcomeTimer: null,
    welcomeSeen: false,
    welcomeEligible: false,
    requested: false,

    init() {
        document.documentElement.classList.add('jivo-chat-minimized');
        let startedAt = Date.now();
        try {
            this.welcomeSeen = sessionStorage.getItem('jivo-welcome-seen') === '1';
            startedAt = Number(sessionStorage.getItem('jivo-welcome-started')) || startedAt;
            sessionStorage.setItem('jivo-welcome-started', String(startedAt));
        } catch {
            // При недоступном хранилище таймер действует только на текущей странице.
        }
        if (!this.welcomeSeen) {
            this.welcomeTimer = setTimeout(() => {
                this.welcomeEligible = true;
                this.syncUnread();
            }, Math.max(0, WELCOME_DELAY_MS - (Date.now() - startedAt)));
        }

        window.jivo_onOpen = () => {
            if (window.matchMedia('(max-width: 991px)').matches && !this.requested) {
                window.jivo_api?.close();
                return;
            }
            document.documentElement.classList.remove('jivo-chat-minimized');
            document.documentElement.classList.add('jivo-chat-open');
            this.markWelcomeSeen();
        };
        window.jivo_onClose = () => this.setClosed();
        window.jivo_onChangeState = (state) => {
            if (state === 'label' || state === 'chat/min') {
                this.setClosed();
            } else if (this.requested) {
                document.documentElement.classList.add('jivo-chat-open');
                document.documentElement.classList.remove('jivo-chat-minimized');
            }
        };
        window.jivo_onMessageReceived = () => {
            this.syncUnread();
        };
        // Jivo's mobile contact menu can close without invoking its widget callbacks.
        let menuWasOpen = document.documentElement.classList.contains('jivo-site-full-block');
        let menuCloseTimer;
        new MutationObserver(() => {
            const menuIsOpen = document.documentElement.classList.contains('jivo-site-full-block');
            const menuClosed = menuWasOpen && !menuIsOpen;
            menuWasOpen = menuIsOpen;
            if (menuIsOpen) clearTimeout(menuCloseTimer);
            if (menuClosed && window.matchMedia('(max-width: 991px)').matches) {
                menuCloseTimer = setTimeout(() => {
                    if (!document.documentElement.classList.contains('jivo-site-full-block')) this.setClosed();
                }, 150);
            }
        }).observe(document.documentElement, {attributes: true, attributeFilter: ['class']});
        if (window.matchMedia('(min-width: 992px)').matches) {
            this.load().catch(() => {});
        } else {
            setTimeout(() => this.load().catch(() => {}), MOBILE_PRELOAD_DELAY_MS);
        }
    },

    setClosed() {
        this.requested = false;
        document.documentElement.classList.remove('jivo-chat-open');
        document.documentElement.classList.add('jivo-chat-minimized');
    },

    markWelcomeSeen() {
        clearTimeout(this.welcomeTimer);
        this.welcomeSeen = true;
        this.unread = 0;
        try {
            sessionStorage.setItem('jivo-welcome-seen', '1');
        } catch {
            // Состояние остаётся в памяти текущей страницы.
        }
    },

    syncUnread() {
        if (!this.ready || (!this.welcomeSeen && !this.welcomeEligible)) return;
        const count = window.jivo_api?.getUnreadMessagesCount?.();
        if (typeof count === 'number' && Number.isFinite(count)) this.unread = Math.max(0, count);
    },

    load() {
        if (this.ready) return Promise.resolve();
        if (this.pending) return this.pending;

        this.pending = new Promise((resolve, reject) => {
            const script = document.createElement('script');
            const fail = () => {
                clearTimeout(timer);
                script.remove();
                reject(new Error('Chat failed to load'));
            };
            const timer = setTimeout(fail, 15000);
            window.jivo_onLoadCallback = () => {
                clearTimeout(timer);
                this.ready = true;
                this.syncUnread();
                resolve();
            };
            script.src = `https://code.jivo.ru/widget/${encodeURIComponent(this.$el.dataset.widgetId)}`;
            script.async = true;
            script.onerror = fail;
            document.body.appendChild(script);
        }).catch((error) => {
            this.pending = null;
            throw error;
        });
        return this.pending;
    },

    async open() {
        if (this.loading) return;
        this.loading = true;
        try {
            await this.load();
            this.requested = true;
            document.documentElement.classList.add('jivo-chat-open');
            document.documentElement.classList.remove('jivo-chat-minimized');
            const result = window.jivo_api.open({start: 'menu'});
            if (result?.result === 'fail') throw new Error('Chat could not open');
            this.markWelcomeSeen();
        } catch {
            this.setClosed();
            Alpine.store('alerts').show('danger', 'Не удалось открыть чат. Пожалуйста, позвоните нам.');
        } finally {
            this.loading = false;
        }
    },
});
