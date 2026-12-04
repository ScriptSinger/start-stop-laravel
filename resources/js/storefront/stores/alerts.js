/*
 * Всплывающее уведомление (uniFlyAlert темы): одно за раз, 5 секунд —
 * как в настройках старого сайта.
 */
export default {
    current: null,
    timer: null,
    snackbars: {wishlist: null, compare: null},

    init() {
        try {
            const saved = JSON.parse(sessionStorage.getItem('saved-items-snackbars') || 'null');
            if (saved) {
                this.snackbars = {wishlist: saved.wishlist ?? null, compare: saved.wishlist ? null : (saved.compare ?? null)};
            } else {
                const previous = JSON.parse(sessionStorage.getItem('saved-items-snackbar') || 'null');
                if (previous?.href) {
                    const key = new URL(previous.href, location.href).pathname.includes('compare') ? 'compare' : 'wishlist';
                    this.snackbars[key] = previous;
                    sessionStorage.removeItem('saved-items-snackbar');
                    sessionStorage.setItem('saved-items-snackbars', JSON.stringify(this.snackbars));
                }
            }
        } catch {
            this.snackbars = {wishlist: null, compare: null};
        }
    },

    show(type, message) {
        clearTimeout(this.timer);
        this.current = {type, message};
        this.timer = setTimeout(() => this.hide(), 5000);
    },

    hide() {
        this.current = null;
    },

    showSnackbar(list, message, href) {
        this.snackbars = {wishlist: null, compare: null, [list]: {message, href}};
        try {
            sessionStorage.setItem('saved-items-snackbars', JSON.stringify(this.snackbars));
        } catch {
            // Уведомление остаётся доступным в текущей вкладке без хранилища.
        }
    },

    hideSnackbar(list) {
        this.snackbars[list] = null;
        try {
            sessionStorage.setItem('saved-items-snackbars', JSON.stringify(this.snackbars));
        } catch {
            // Хранилище может быть недоступно в браузере.
        }
    },
};
