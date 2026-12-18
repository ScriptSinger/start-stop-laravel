// Проверка штатной кнопки Jivo. Требуется доступ к серверу виджета.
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
            await store.goto('http://localhost/', {waitUntil: 'domcontentloaded'});
            await store.waitForFunction(() => window.jivo_api, null, {timeout: 20000});
            const launcher = store.locator('.__jivoDesktopButton, .__jivoMobileButton').first();
            await launcher.waitFor({state: 'visible', timeout: 10000});
            await launcher.click({trial: true, timeout: 5000});
            if (await store.locator('[data-chat-open], .mobile-chat-invitation').count()) throw new Error('Витрина дублирует виджет');
            results.push({isMobile, launcherVisible: true});
        } finally {
            await context.close();
        }
    }
    return results;
}
