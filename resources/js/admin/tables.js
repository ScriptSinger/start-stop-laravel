/*
 * Админка: таблицы с атрибутом data-resizable. Ширину колонок меняют
 * перетаскиванием границы в шапке; начальные ширины в процентах можно задать
 * атрибутом data-widths="20,60,20". Текст ячейки, который не поместился,
 * при наведении показывается подсказкой (title).
 */
const MIN_COLUMN_WIDTH = 48;

window.addEventListener('keydown', (event) => {
    if (event.key.toLowerCase() !== 'k' || !window.Alpine) {
        return;
    }

    document.querySelectorAll('.search-button-keys').forEach((keys) => {
        window.Alpine.$data(keys).isCtrlPressed = event.ctrlKey || event.metaKey;
    });
}, true);

function applyInitialWidths(table, headers) {
    const widths = (table.dataset.widths || '').split(',').map(Number);

    if (widths.length !== headers.length || widths.some((width) => !(width > 0))) {
        return;
    }

    headers.forEach((header, index) => {
        header.style.width = `${widths[index]}%`;
    });
}

function freezeWidths(headers) {
    headers.forEach((header) => {
        header.style.width = `${header.getBoundingClientRect().width}px`;
    });
}

function addResizer(header, headers) {
    const handle = document.createElement('span');
    handle.className = 'col-resizer';
    header.append(handle);

    handle.addEventListener('pointerdown', (event) => {
        event.preventDefault();
        handle.setPointerCapture(event.pointerId);
        handle.classList.add('is-active');
        freezeWidths(headers);

        const startX = event.clientX;
        const startWidth = header.getBoundingClientRect().width;

        const move = (moveEvent) => {
            header.style.width = `${Math.max(MIN_COLUMN_WIDTH, startWidth + moveEvent.clientX - startX)}px`;
        };

        const stop = () => {
            handle.classList.remove('is-active');
            handle.removeEventListener('pointermove', move);
            handle.removeEventListener('pointerup', stop);
            handle.removeEventListener('pointercancel', stop);
        };

        handle.addEventListener('pointermove', move);
        handle.addEventListener('pointerup', stop);
        handle.addEventListener('pointercancel', stop);
    });
}

function showFullTextOnHover(table) {
    table.addEventListener('mouseover', (event) => {
        const cell = event.target.closest('td, th');

        if (!cell || !table.contains(cell)) {
            return;
        }

        const content = cell.firstElementChild || cell;
        const truncated = content.scrollWidth > content.clientWidth;

        if (truncated) {
            cell.title = cell.textContent.trim();
        } else {
            cell.removeAttribute('title');
        }
    });
}

function enhance(table) {
    if (table.dataset.resizableReady) {
        return;
    }

    table.dataset.resizableReady = '1';

    const headers = [...table.querySelectorAll('thead th')];

    applyInitialWidths(table, headers);
    headers.slice(0, -1).forEach((header) => addResizer(header, headers));
    showFullTextOnHover(table);
}

function enhanceAll() {
    document.querySelectorAll('table[data-resizable]').forEach(enhance);
    document.querySelectorAll('input[data-product-search-url]').forEach(enhanceProductSearch);
}

function enhanceProductSearch(input) {
    if (input.dataset.productSearchReady) return;
    input.dataset.productSearchReady = '1';

    const selectedIdName = input.name.includes('offer_name') ? 'offer_search_id' : 'product_search_id';
    const selectedId = input.form?.querySelector(`[name="filter[${selectedIdName}]"]`);
    const list = document.createElement('div');
    list.className = 'product-search-suggestions';
    list.hidden = true;
    input.parentElement.append(list);
    let timer;
    let sequence = 0;

    const searchProducts = (delay = 300) => {
        clearTimeout(timer);
        const query = input.value.trim();
        const current = ++sequence;
        list.hidden = true;
        timer = setTimeout(async () => {
            try {
                const url = new URL(input.dataset.productSearchUrl, window.location.origin);
                url.searchParams.set('query', query);
                const response = await fetch(url, {headers: {'Accept': 'application/json'}});
                if (!response.ok) return;
                const data = await response.json();
                if (current !== sequence || !input.isConnected) return;
                list.replaceChildren();
                for (const product of data.options) {
                    const option = document.createElement('button');
                    option.type = 'button';
                    option.textContent = product.label;
                    option.addEventListener('click', () => {
                        input.value = product.name;
                        input.dispatchEvent(new Event('input', {bubbles: true}));
                        if (selectedId) selectedId.value = product.value;
                        clearTimeout(timer);
                        sequence++;
                        list.hidden = true;
                    });
                    list.append(option);
                }
                list.hidden = !data.options.length;
            } catch {
                if (current === sequence) list.hidden = true;
            }
        }, delay);
    };
    input.addEventListener('input', () => {
        if (selectedId) selectedId.value = '';
        searchProducts();
    });
    input.addEventListener('focus', () => searchProducts(0));
    input.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            clearTimeout(timer);
            sequence++;
            list.hidden = true;
        }
        if (event.key === 'ArrowDown' && !list.hidden) {
            event.preventDefault();
            list.querySelector('button')?.focus();
        }
    });
    document.addEventListener('click', (event) => {
        if (event.target !== input && !list.contains(event.target)) {
            clearTimeout(timer);
            sequence++;
            list.hidden = true;
        }
    });
}

document.addEventListener('DOMContentLoaded', enhanceAll);
new MutationObserver(enhanceAll).observe(document.documentElement, {childList: true, subtree: true});
