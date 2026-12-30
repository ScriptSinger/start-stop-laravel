export default ({rememberHours}) => ({
    init() {
        const root = document.documentElement;
        if (root.classList.contains('cookie-notice-accepted')) return;

        this.observer = new ResizeObserver(([entry]) => {
            root.style.setProperty('--cookie-notice-height', `${entry.target.offsetHeight}px`);
        });
        this.observer.observe(this.$el, {box: 'border-box'});
    },

    accept() {
        document.cookie = `notificationOffTime=1; path=/; max-age=${rememberHours * 3600}; SameSite=Lax`;
        document.documentElement.classList.add('cookie-notice-accepted');
        this.observer?.disconnect();
        document.documentElement.style.removeProperty('--cookie-notice-height');
    },
});
