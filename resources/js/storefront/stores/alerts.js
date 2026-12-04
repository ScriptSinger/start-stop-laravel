/*
 * Всплывающее уведомление (uniFlyAlert темы): одно за раз, 5 секунд —
 * как в настройках старого сайта.
 */
export default {
    current: null,
    timer: null,
    snackbar: null,

    init() {
        try {
            const saved = JSON.parse(sessionStorage.getItem('saved-items-snackbar') || 'null');
            const previous = JSON.parse(sessionStorage.getItem('saved-items-snackbars') || 'null');
            this.snackbar = saved ?? previous?.wishlist ?? previous?.compare ?? null;
            if (previous) {
                sessionStorage.removeItem('saved-items-snackbars');
                if (this.snackbar) sessionStorage.setItem('saved-items-snackbar', JSON.stringify(this.snackbar));
            }
        } catch {
            this.snackbar = null;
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

    showSnackbar(message, href) {
        this.snackbar = {message, href};
        try {
            sessionStorage.setItem('saved-items-snackbar', JSON.stringify(this.snackbar));
        } catch {
            // Уведомление остаётся доступным в текущей вкладке без хранилища.
        }
    },

    hideSnackbar() {
        this.snackbar = null;
        try {
            sessionStorage.removeItem('saved-items-snackbar');
        } catch {
            // Хранилище может быть недоступно в браузере.
        }
    },
};
