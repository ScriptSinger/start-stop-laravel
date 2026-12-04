/** Отображает состояние по регулярному расписанию магазина в часовом поясе Уфы. */
export default function initStoreHours() {
        document.querySelectorAll('[data-store-hours]').forEach((element) => {
        const {open, close} = element.dataset;
        if (!/^\d{2}:\d{2}$/.test(open) || !/^\d{2}:\d{2}$/.test(close) || open >= close) return;
    
        const update = () => {
            const time = new Intl.DateTimeFormat('ru-RU', {
                timeZone: 'Asia/Yekaterinburg', hour: '2-digit', minute: '2-digit', hourCycle: 'h23',
            }).format(new Date());
            const isOpen = time >= open && time < close;
            element.textContent = isOpen ? 'Открыто сейчас' : 'Закрыто сейчас';
            element.classList.toggle('is-open', isOpen);
            element.hidden = false;
        };
        update();
        window.setInterval(update, 60000);
    });
}
