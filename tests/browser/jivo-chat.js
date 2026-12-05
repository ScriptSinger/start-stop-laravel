// Выполняется Playwright MCP через browser_run_code_unsafe с filename этого файла.
async (page) => {
    const widgetUrl = 'https://code.jivo.ru/widget/**';
    const mockWidget = `
        window.__chatTest = {unread: 0, opens: [], closes: 0};
        const root = document.createElement('jdiv');
        root.innerHTML = '<jdiv class="__jivoDesktopButton"></jdiv><jdiv id="jcont">Чат</jdiv>';
        document.body.appendChild(root);
        window.jivo_api = {
            getUnreadMessagesCount: () => window.__chatTest.unread,
            open: (options) => { window.__chatTest.opens.push(options); window.jivo_onOpen(); return {result: 'ok'}; },
            close: () => { window.__chatTest.closes++; window.jivo_onClose(); return {result: 'ok'}; },
        };
        window.jivo_onLoadCallback();
    `;

    await page.setViewportSize({width: 375, height: 800});
    await page.route(widgetUrl, (route) => route.fulfill({status: 200, contentType: 'application/javascript', body: mockWidget}));
    try {
        await page.goto('http://localhost/', {waitUntil: 'domcontentloaded'});
        await page.evaluate(() => {
            sessionStorage.removeItem('jivo-welcome-seen');
            sessionStorage.setItem('jivo-welcome-started', String(Date.now() - 31000));
        });
        await page.reload({waitUntil: 'domcontentloaded'});
        await page.waitForFunction(() => window.__chatTest !== undefined, {timeout: 10000});

        const initial = await page.evaluate(() => ({
            badge: document.querySelector('[data-widget-id] .mobile-navigation__count').textContent,
            launcher: getComputedStyle(document.querySelector('.__jivoDesktopButton')).visibility,
        }));
        if (initial.badge !== '1' || initial.launcher !== 'hidden') throw new Error(`Начальное состояние: ${JSON.stringify(initial)}`);

        await page.evaluate(() => { window.jivo_onOpen(); });
        if (await page.evaluate(() => window.__chatTest.closes) !== 1) throw new Error('Автоматическое открытие не заблокировано');

        await page.evaluate(() => { window.__chatTest.unread = 1; window.jivo_onMessageReceived(); });
        await page.waitForFunction(() => document.querySelector('[data-widget-id] .mobile-navigation__count').textContent === '1');
        await page.evaluate(() => Alpine.store('alerts').showSnackbar('В сравнении: 4', '/compare-products'));
        await page.locator('[data-widget-id]').click();
        const opened = await page.evaluate(() => ({
            start: window.__chatTest.opens.at(-1)?.start,
            window: getComputedStyle(document.querySelector('#jcont')).visibility,
            badge: document.querySelector('[data-widget-id] .mobile-navigation__count').textContent,
            snackbar: getComputedStyle(document.querySelector('.snackbar-stack')).visibility,
        }));
        if (opened.start !== 'chat' || opened.window !== 'visible' || opened.badge !== '0' || opened.snackbar !== 'hidden') throw new Error(`Открытие: ${JSON.stringify(opened)}`);

        await page.evaluate(() => { window.jivo_api.close(); });
        if (await page.locator('.__jivoDesktopButton').evaluate((element) => getComputedStyle(element).visibility) !== 'hidden') throw new Error('Ярлык не скрылся');
        if (await page.locator('.snackbar-stack').evaluate((element) => getComputedStyle(element).visibility) !== 'visible') throw new Error('Уведомление не вернулось после закрытия чата');

        await page.unroute(widgetUrl);
        await page.route(widgetUrl, (route) => route.abort());
        await page.evaluate(() => {
            sessionStorage.removeItem('jivo-welcome-seen');
            sessionStorage.setItem('jivo-welcome-started', String(Date.now() - 31000));
        });
        await page.reload({waitUntil: 'domcontentloaded'});
        await page.locator('[data-widget-id]').click();
        await page.getByText('Не удалось открыть чат. Пожалуйста, позвоните нам.').waitFor({state: 'visible'});
        if (await page.locator('[data-widget-id] .mobile-navigation__count').isVisible()) throw new Error('При ошибке загрузки показано непрочитанное сообщение');
        return {initial, opened, automaticOpeningBlocked: true, retryErrorShown: true, noFalseBadge: true};
    } finally {
        await page.unroute(widgetUrl);
    }
}
