async (page) => {
    const results = [];
    for (const isMobile of [true, false]) {
        const context = await page.context().browser().newContext({
            isMobile, hasTouch: isMobile,
            viewport: isMobile ? {width: 390, height: 844} : {width: 1440, height: 900},
            ...(isMobile && {userAgent: 'Mozilla/5.0 (Linux; Android 12; Pixel 5) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36'}),
        });
        try {
            const store = await context.newPage();
            const settings = store.waitForResponse(response => response.url().endsWith('/settings') && response.request().method() === 'POST');
            await store.goto('https://start-stop.su/', {waitUntil: 'domcontentloaded'});
            if (!(await settings).ok()) throw new Error('Chat CRM отклонил запрос настроек');
            const launcher = store.locator('[data-layout] .launcher');
            await launcher.click({trial: true, timeout: 10000});
            if (await store.locator('script[src*="code.jivo.ru"], .fly-block__scrollup').count()) throw new Error('На странице остались старые кнопки');
            const session = store.waitForResponse(response => response.url().endsWith('/session') && response.request().method() === 'POST');
            await launcher.click();
            if (!(await session).ok()) throw new Error('Не удалось открыть сессию чата');
            await store.getByRole('region', {name: 'Чат', exact: true}).locator('textarea').click({trial: true});
            await store.locator('.close-chat').click();
            await launcher.waitFor({state: 'visible'});
            results.push({isMobile, chatAvailable: true});
        } finally {
            await context.close();
        }
    }
    return results;
}
