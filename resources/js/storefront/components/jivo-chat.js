import Alpine from 'alpinejs';

const MOBILE_PRELOAD_DELAY_MS = 5000;

export default (widgetId) => ({
    loading: false,
    unread: 0,
    invitationDismissed: false,
    ready: false,
    pending: null,

    init() {
        this.setClosed();
        try {
            this.invitationDismissed = sessionStorage.getItem('jivo-invitation-dismissed') === '1';
        } catch { /* Private browsing can restrict storage. */ }
        window.jivo_onOpen = () => {
            this.setOpen();
            this.unread = 0;
        };
        window.jivo_onClose = () => this.setClosed();
        window.jivo_onChangeState = (state) => {
            if (state === 'label' || state === 'chat/min') {
                this.setClosed();
            } else if (['chat', 'call', 'chat/call', 'menu'].includes(state)) {
                this.setOpen();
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
            if (menuIsOpen === menuWasOpen) return;
            menuWasOpen = menuIsOpen;
            if (menuIsOpen) {
                clearTimeout(menuCloseTimer);
                this.setOpen();
            } else if (window.matchMedia('(max-width: 991px)').matches) {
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
        document.documentElement.classList.remove('jivo-chat-open');
        document.documentElement.classList.add('jivo-chat-minimized');
    },

    setOpen() {
        document.documentElement.classList.remove('jivo-chat-minimized');
        document.documentElement.classList.add('jivo-chat-open');
    },

    dismissInvitation() {
        this.invitationDismissed = true;
        try {
            sessionStorage.setItem('jivo-invitation-dismissed', '1');
        } catch { /* Keep the dismissal for the current page. */ }
    },

    syncUnread() {
        if (!this.ready) return;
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
            script.src = `https://code.jivo.ru/widget/${encodeURIComponent(widgetId)}`;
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
            this.setOpen();
            const result = window.jivo_api.open({start: 'chat'});
            if (result?.result === 'fail') throw new Error('Chat could not open');
            this.unread = 0;
        } catch {
            this.setClosed();
            Alpine.store('alerts').show('danger', 'Не удалось открыть чат. Пожалуйста, позвоните нам.');
        } finally {
            this.loading = false;
        }
    },
});
