/** Отображает состояние магазина с учётом исключений по датам Уфы. */
export default function initStoreHours() {
    document.querySelectorAll('[data-store-hours]').forEach((element) => {
        let exceptions;
        try {
            exceptions = JSON.parse(element.dataset.exceptions || '{}');
        } catch {
            return;
        }
        if (!exceptions || typeof exceptions !== 'object') return;

        const update = () => {
            const parts = new Intl.DateTimeFormat('en-CA', {
                timeZone: 'Asia/Yekaterinburg', year: 'numeric', month: '2-digit', day: '2-digit',
                hour: '2-digit', minute: '2-digit', hourCycle: 'h23',
            }).formatToParts(new Date());
            const values = Object.fromEntries(parts.map(({type, value}) => [type, value]));
            const date = `${values.year}-${values.month}-${values.day}`;
            const time = `${values.hour}:${values.minute}`;
            const isException = Object.hasOwn(exceptions, date);
            const hours = isException
                ? exceptions[date]
                : {from: element.dataset.open, to: element.dataset.close};

            const validTime = /^(?:[01]\d|2[0-3]):[0-5]\d$/;
            if (hours !== null && (!hours || !validTime.test(hours.from) || !validTime.test(hours.to) || hours.from >= hours.to)) {
                element.hidden = true;
                return;
            }

            const isOpen = hours !== null && time >= hours.from && time < hours.to;
            element.textContent = hours === null ? 'Сегодня закрыто' : (isOpen ? 'Открыто сейчас' : 'Закрыто сейчас');
            if (isException && hours !== null) element.textContent += ` · сегодня ${hours.from}–${hours.to}`;
            element.classList.toggle('is-open', isOpen);
            element.hidden = !isOpen && element.dataset.hideClosed === 'true';
        };

        update();
        window.setInterval(update, 60000);
    });
}
